<?php

namespace App\Controllers;

use App\Models\Post;
use App\Models\User;
use Framework\Core\BaseController;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Class AdminController
 *
 * The administration of the application, only for users with the role admin.
 *
 * Logging in is not the same as a permission: the login says WHO the user is (authentication), authorize() decides
 * WHAT the user may do (authorization). An ordinary logged-in user gets the error 403 here. The check runs on every
 * request, hiding the link in the menu is not enough (anybody can type ?c=admin into the address bar).
 *
 * @package App\Controllers
 */
class AdminController extends BaseController
{
    /**
     * Only an admin can use the actions of this controller. An anonymous user is redirected to the login page,
     * a logged-in user without the role admin gets the error 403.
     */
    public function authorize(Request $request, string $action): bool
    {
        return $this->user->isLoggedIn() && $this->user->isAdmin();
    }

    /**
     * Overview of the users and the number of their posts.
     */
    public function index(Request $request): Response
    {
        $users = User::getAll(orderBy: '`login`');
        $postCounts = [];
        foreach ($users as $user) {
            $postCounts[$user->getId()] = Post::getCount('`userId` = ?', [$user->getId()]);
        }
        return $this->html(['users' => $users, 'postCounts' => $postCounts]);
    }
}
