<?php

namespace App\Controllers;

use App\Configuration;
use App\Models\Post;
use Framework\Core\BaseController;
use Framework\Http\AllowedMethods;
use Framework\Http\HttpException;
use Framework\Http\Request;
use Framework\Http\Responses\Response;
use Framework\Http\UploadedFile;

/**
 * Class PostController
 *
 * Example of a complete CRUD (create, read, update, delete) for posts. It shows the recommended way of working with
 * the framework; use it as a template for your own controllers:
 *
 * - authorize(): the list is public, the other actions only for logged-in users,
 * - the owner check: a post can be edited and deleted only by its author or by an admin,
 * - actions that change data accept only POST (#[AllowedMethods('POST')]), forms contain the CSRF token,
 * - validation: on errors the form is shown again with the entered values and the errors at the fields,
 * - POST -> redirect -> GET with a flash message after a successful change,
 * - file upload with UploadedFile::validate() and storeSafely(),
 * - setFromRequest() sets only the properties allowed by Post::$fillable, the owner is set from the logged-in user,
 * - pagination with getCount(), limit and offset.
 *
 * @package App\Controllers
 */
class PostController extends BaseController
{
    /**
     * Number of posts on one page of the list.
     */
    private const PER_PAGE = 6;

    /**
     * Maximum size of an uploaded image (2 MB).
     */
    private const MAX_IMAGE_SIZE = 2 * 1024 * 1024;

    /**
     * Maximum length of the text of a post.
     */
    public const MAX_TEXT_LENGTH = 1000;

    /**
     * Everybody can see the list of posts, the other actions require the login (the owner is checked in the actions).
     */
    public function authorize(Request $request, string $action): bool
    {
        return $action === 'index' || $this->user->isLoggedIn();
    }

    /**
     * The list of posts, the newest first, divided into pages (?c=post&page=2).
     */
    public function index(Request $request): Response
    {
        $pages = max(1, (int)ceil(Post::getCount() / self::PER_PAGE));
        // The page number comes from the URL: getInt() accepts only a whole number (otherwise the error 400), a number
        // out of the range is moved to the first or the last page
        $page = min($pages, max(1, $request->getInt('page', 1)));

        $posts = Post::getAll(
            orderBy: '`createdAt` DESC, `id` DESC',
            limit: self::PER_PAGE,
            offset: ($page - 1) * self::PER_PAGE
        );
        return $this->html(['posts' => $posts, 'page' => $page, 'pages' => $pages]);
    }

    /**
     * The form for a new post.
     */
    public function add(Request $request): Response
    {
        return $this->html(['post' => new Post(), 'errors' => []], 'form');
    }

    /**
     * The form for editing an existing post.
     */
    public function edit(Request $request): Response
    {
        $post = $this->getPostOr404($request->getInt('id', min: 1));
        $this->requireOwner($post);
        return $this->html(['post' => $post, 'errors' => []], 'form');
    }

    /**
     * Saves a new or an edited post (the form of add and edit).
     */
    #[AllowedMethods('POST')]
    public function save(Request $request): Response
    {
        // A new post, or an existing one (hidden field id)? The owner of an existing post is checked.
        $id = $request->postInt('id', min: 1);
        if ($id !== null) {
            $post = $this->getPostOr404($id);
            $this->requireOwner($post);
        } else {
            $post = new Post();
            $post->setUserId($this->user->getId()); // the owner is the logged-in user, never a value from the form
        }

        // Only the properties from Post::$fillable (text). A value that does not fit the type of the property (e.g. an
        // array sent as text[]=x) is not set, its name is returned.
        $invalid = $post->setFromRequest($request);
        $post->setText(trim((string)$post->getText()));

        // The errors are indexed by the name of the form field, so the form can show each error at its field
        $errors = $this->validate($post);
        if (in_array('text', $invalid, true)) {
            $errors['text'] = 'The text of the post is not valid.';
        }
        $image = $request->file('image');
        $hasImage = $image instanceof UploadedFile && $image->getError() !== UPLOAD_ERR_NO_FILE;
        if ($hasImage && ($error = $image->validate(maxSize: self::MAX_IMAGE_SIZE)) !== null) {
            $errors['image'] = 'The image cannot be uploaded: ' . $error;
        }

        if ($errors === []) {
            try {
                $oldImage = $post->getImage();
                if ($hasImage) {
                    // A random file name with the extension by the real file type (never the name from the user)
                    $post->setImage($image->storeSafely(Configuration::UPLOAD_DIR, maxSize: self::MAX_IMAGE_SIZE));
                } elseif ($request->post('removeImage') !== null) {
                    $post->setImage(null);
                }
                if ($post->getImage() !== $oldImage) {
                    $this->deleteImage($oldImage);
                }
            } catch (\RuntimeException $e) {
                // Typically the web server cannot write to public/uploads (in Docker: chmod 777 public/uploads)
                $errors['image'] = 'The image cannot be saved: ' . $e->getMessage();
            }
        }

        if ($errors !== []) {
            // Show the form again with the entered values and the errors (no redirect, the values would be lost)
            return $this->html(['post' => $post, 'errors' => $errors], 'form');
        }

        $post->save();
        $this->flash('success', $id !== null ? 'The post was saved.' : 'The post was added.');
        return $this->redirect($this->url('post.index'));
    }

    /**
     * Deletes a post (a form with the POST method, never a link).
     */
    #[AllowedMethods('POST')]
    public function delete(Request $request): Response
    {
        $post = $this->getPostOr404($request->postInt('id', min: 1));
        $this->requireOwner($post);

        $post->delete();
        $this->deleteImage($post->getImage());
        $this->flash('success', 'The post was deleted.');
        // Back to the page with the delete button (only a page of this application), otherwise to the list
        return $this->redirectBack($this->url('post.index'));
    }

    /**
     * Loads the post, or ends with the error 404 if it does not exist.
     */
    private function getPostOr404(?int $id): Post
    {
        $post = $id === null ? null : Post::getOne($id);
        if ($post === null) {
            throw new HttpException(404, 'The post does not exist.');
        }
        return $post;
    }

    /**
     * Only the author of the post or an admin can change it. Without this check, any logged-in user could edit
     * or delete any post just by changing the id in the request.
     */
    private function requireOwner(Post $post): void
    {
        if ($post->getUserId() !== $this->user->getId() && !$this->user->isAdmin()) {
            throw new HttpException(403, 'Only the author can change this post.');
        }
    }

    /**
     * Validates the post, returns the error messages indexed by the name of the form field (empty if valid).
     *
     * @return array<string, string>
     */
    private function validate(Post $post): array
    {
        $errors = [];
        $length = mb_strlen((string)$post->getText());
        if ($length === 0) {
            $errors['text'] = 'The text of the post must not be empty.';
        } elseif ($length > self::MAX_TEXT_LENGTH) {
            $errors['text'] = 'The text of the post can have at most ' . self::MAX_TEXT_LENGTH . " characters ($length given).";
        }
        return $errors;
    }

    /**
     * Deletes the image file of a post (if there is one).
     */
    private function deleteImage(?string $image): void
    {
        if ($image !== null && is_file(Configuration::UPLOAD_DIR . $image)) {
            unlink(Configuration::UPLOAD_DIR . $image);
        }
    }
}
