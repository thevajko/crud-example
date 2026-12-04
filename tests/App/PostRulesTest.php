<?php

namespace Tests\App;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\TestDatabase;

/**
 * Tests of the rules of the posts (App\Controllers\PostController): who can change a post, which requests can
 * change data and what happens with an invalid input.
 *
 * Every negative test ("alice cannot...") checks two things: the response (the status code) AND the database (the data
 * did not change). The status alone is not enough: an action can change the data and only then end with an error.
 * Every forbidden operation has also a positive test ("the owner can..."), otherwise the negative test would pass
 * even if the operation did not work at all.
 */
class PostRulesTest extends AppTestCase
{
    // ---- The owner of the post ----

    public function testOwnerCanEditOwnPost(): void
    {
        $alice = $this->browser('alice');
        $this->assertStatus(200, $alice->get("?c=post&a=edit&id={$this->alicePost}"));

        $result = $alice->post('?c=post&a=save', ['id' => $this->alicePost, 'text' => 'Changed by Alice']);

        $this->assertStatus(302, $result); // POST -> redirect -> GET
        $this->assertSame('Changed by Alice', TestDatabase::findPost($this->alicePost)['text']);
    }

    public function testUserCannotOpenFormOfForeignPost(): void
    {
        $this->assertStatus(403, $this->browser('alice')->get("?c=post&a=edit&id={$this->bobPost}"));
    }

    public function testUserCannotSaveForeignPost(): void
    {
        // Alice does not use the form (she would not get it), she sends the request herself with the id of Bob's post
        $result = $this->browser('alice')->post('?c=post&a=save', ['id' => $this->bobPost, 'text' => 'Hacked']);

        $this->assertStatus(403, $result);
        $this->assertSame('Post of Bob', TestDatabase::findPost($this->bobPost)['text']);
    }

    public function testUserCannotDeleteForeignPost(): void
    {
        $result = $this->browser('alice')->post('?c=post&a=delete', ['id' => $this->bobPost]);

        $this->assertStatus(403, $result);
        $this->assertNotNull(TestDatabase::findPost($this->bobPost));
    }

    public function testOwnerCanDeleteOwnPost(): void
    {
        $result = $this->browser('alice')->post('?c=post&a=delete', ['id' => $this->alicePost]);

        $this->assertStatus(302, $result);
        $this->assertNull(TestDatabase::findPost($this->alicePost));
    }

    public function testAdminCanChangeAndDeleteForeignPost(): void
    {
        $admin = $this->browser('admin');

        $this->assertStatus(302, $admin->post('?c=post&a=save', ['id' => $this->bobPost, 'text' => 'Moderated']));
        $this->assertSame('Moderated', TestDatabase::findPost($this->bobPost)['text']);

        $this->assertStatus(302, $admin->post('?c=post&a=delete', ['id' => $this->bobPost]));
        $this->assertNull(TestDatabase::findPost($this->bobPost));
    }

    public function testNewPostBelongsToLoggedInUserNotToValueFromForm(): void
    {
        // The form has no field userId, but anybody can add it to the request (mass assignment)
        $result = $this->browser('alice')->post('?c=post&a=save', ['text' => 'New post', 'userId' => $this->bob]);

        $this->assertStatus(302, $result);
        $row = TestDatabase::pdo()->query("SELECT * FROM `posts` WHERE `text` = 'New post'")->fetch();
        $this->assertSame($this->alice, (int)$row['userId']);
    }

    public function testEditingDoesNotChangeOwner(): void
    {
        $this->browser('alice')->post('?c=post&a=save', ['id' => $this->alicePost, 'text' => 'X', 'userId' => $this->bob]);

        $this->assertSame($this->alice, (int)TestDatabase::findPost($this->alicePost)['userId']);
    }

    // ---- Anonymous user ----

    public function testAnonymousUserCanReadButNotWrite(): void
    {
        $anonymous = $this->browser();
        $list = $anonymous->get('?c=post');
        $this->assertStatus(200, $list);
        $this->assertStringContainsString('Post of Bob', $list->body);

        // Without the login, the request does not even reach the action: the user is redirected to the login page
        $this->assertRedirectToLogin($anonymous->post('?c=post&a=save', ['text' => 'Spam'], withToken: false));
        $this->assertRedirectToLogin($anonymous->post('?c=post&a=delete', ['id' => $this->bobPost], withToken: false));
        $this->assertSame(3, TestDatabase::countPosts());
    }

    // ---- HTTP method: GET never changes data ----

    public function testGetRequestDoesNotDelete(): void
    {
        // A link (GET) to delete would be dangerous: a crawler or a prefetch of the browser could open it
        $result = $this->browser('alice')->get("?c=post&a=delete&id={$this->alicePost}");

        $this->assertStatus(405, $result);
        $this->assertNotNull(TestDatabase::findPost($this->alicePost));
    }

    public function testGetRequestDoesNotSave(): void
    {
        $result = $this->browser('alice')->get("?c=post&a=save&id={$this->alicePost}&text=Changed");

        $this->assertStatus(405, $result);
        $this->assertSame('Post of Alice', TestDatabase::findPost($this->alicePost)['text']);
    }

    // ---- CSRF token ----

    public function testInvalidCsrfTokenPreventsWrite(): void
    {
        // A foreign website can send a form to our application, the cookies of the user are sent with it, but it
        // does not know the token
        $alice = $this->browser('alice');

        $this->assertStatus(403, $alice->post('?c=post&a=save', ['text' => 'Wrong token', '_token' => 'abc']));
        $this->assertStatus(403, $alice->post('?c=post&a=save', ['text' => 'No token'], withToken: false));
        $this->assertStatus(403, $alice->post('?c=post&a=delete', ['id' => $this->alicePost, '_token' => 'abc']));

        $this->assertSame(3, TestDatabase::countPosts());
    }

    public function testTokenOfAnotherSessionIsNotValid(): void
    {
        // Bob's token belongs to Bob's session, it is not valid in the session of Alice
        $bob = $this->browser('bob');
        $page = $bob->get('?c=post');
        preg_match('/name="_token" value="([0-9a-f]+)"/', $page->body, $match);

        $result = $this->browser('alice')->post('?c=post&a=save', ['text' => 'Token of Bob', '_token' => $match[1]]);

        $this->assertStatus(403, $result);
        $this->assertSame(3, TestDatabase::countPosts());
    }

    // ---- Invalid input: a client error (4xx) or the form with an error, never 500 ----

    /**
     * Requests with a value of a wrong type. Such requests do not come from our forms, but anybody can send them.
     * The application must not end with the error 500 (and an entry in the server log), the client gets 400.
     *
     * @return array<string, array{string, string, array<string, mixed>}>
     */
    public static function wrongTypes(): array
    {
        return [
            'page is not a number' => ['GET', '?c=post&page=abc', []],
            'page is an array' => ['GET', '?c=post&page[]=1', []],
            'id of edit is text' => ['GET', '?c=post&a=edit&id=abc', []],
            'id of delete is an array' => ['POST', '?c=post&a=delete', ['id' => ['1']]],
            'id of save is text' => ['POST', '?c=post&a=save', ['id' => 'abc', 'text' => 'X']],
        ];
    }

    /**
     * @param array<string, mixed> $fields
     */
    #[DataProvider('wrongTypes')]
    public function testWrongTypeOfInputEndsWith400(string $method, string $query, array $fields): void
    {
        $alice = $this->browser('alice');
        $result = $method === 'GET' ? $alice->get($query) : $alice->post($query, $fields);

        $this->assertStatus(400, $result);
        $this->assertSame(3, TestDatabase::countPosts());
    }

    public function testNotExistingOrMissingPostEndsWith404(): void
    {
        $alice = $this->browser('alice');
        $this->assertStatus(404, $alice->get('?c=post&a=edit&id=999999'));
        $this->assertStatus(404, $alice->get('?c=post&a=edit'));
    }

    public function testTextAsArrayShowsFormWithError(): void
    {
        // text[]=x: the value does not fit the type of the property, setFromRequest() does not set it
        $result = $this->browser('alice')->post('?c=post&a=save', ['text' => ['x']]);

        $this->assertStatus(200, $result);
        $this->assertStringContainsString('is-invalid', $result->body);
        $this->assertSame(3, TestDatabase::countPosts());
    }

    public function testEmptyTextShowsFormWithError(): void
    {
        $result = $this->browser('alice')->post('?c=post&a=save', ['id' => $this->alicePost, 'text' => '   ']);

        $this->assertStatus(200, $result);
        $this->assertStringContainsString('must not be empty', $result->body);
        $this->assertSame('Post of Alice', TestDatabase::findPost($this->alicePost)['text']);
    }

    // ---- Output escaping ----

    public function testTextOfPostIsEscaped(): void
    {
        TestDatabase::insertPost($this->bob, '<script>alert("XSS")</script>');

        $body = $this->browser()->get('?c=post')->body;

        $this->assertStringNotContainsString('<script>alert', $body);
        $this->assertStringContainsString('&lt;script&gt;alert', $body);
    }
}
