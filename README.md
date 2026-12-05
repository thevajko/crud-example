# Vaííčko CRUD example

A complete example application built on the framework [Vaííčko](https://github.com/thevajko/vaiicko) **4.0.0-beta**, created
for the subject Development of intranet and internet applications (VAII) at the
[Faculty of Management Science and Informatics](https://www.fri.uniza.sk/), [University of Žilina](https://www.uniza.sk/).

It is a list of posts: everybody can read the posts, logged-in users can add them and only the author of a post (or an
admin) can edit or delete it. The example shows the recommended way of working with the framework in one place. Take the
practices from it into your own project, not whole files.

The documentation of the framework (in Slovak) is in the
[`docs` directory of the framework](https://github.com/thevajko/vaiicko/tree/v4/docs), see especially the chapters about
forms, file upload, authentication, authorization and security.

The directory `Framework` is a copy of the framework in the version given by `Framework\Core\App::VERSION` (shown also on
the home page). The test `tests/App/FrameworkVersionTest.php` fails if this README names another version, so the
description and the code cannot drift apart unnoticed. When you compare the example with the documentation, use the
documentation of the same version.

## What it demonstrates

| File | What you find there |
|---|---|
| `App/Controllers/PostController.php` | `authorize()` (the list is public), the check of the owner of a post, `#[AllowedMethods('POST')]` for actions that change data, validation with errors at the form fields, POST → redirect → GET with flash messages, image upload with `UploadedFile::validate()` and `storeSafely()`, pagination with `getCount()`, `limit` and `offset` |
| `App/Controllers/AdminController.php` | the difference between the login and a permission: `authorize()` lets in only users with the role admin, other logged-in users get 403 |
| `App/Models/Post.php` | `$fillable` (protection against mass assignment), the relation to the author (`getOneRelated()`) |
| `App/Models/User.php`, `App/Auth/DbAuthenticator.php` | login of users from the database |
| `App/Views/Post/index.view.php` | Bootstrap cards and grid, escaping with `e()`, buttons by permissions, pagination, a modal dialog with the delete form (POST + CSRF token) |
| `App/Views/Post/form.view.php` | one form for adding and editing, Bootstrap validation classes (`is-invalid`, `invalid-feedback`), the entered values shown again, file upload, removing the image |
| `public/js/script.js` | the modal dialog filled by JavaScript without inline handlers (allowed by the Content-Security-Policy) |
| `docker/sql/01-schema.sql`, `02-data.sql` | tables `users` and `posts`, example users and posts |
| `tests/App/PostRulesTest.php`, `AdminAccessTest.php` | tests of the rules of the application: user A cannot change the post of user B, GET does not delete, an invalid CSRF token prevents the write, a wrong type of input ends with 400, not 500 |

The pages use [Bootstrap 5](https://getbootstrap.com/docs/5.3/), which is included in the layout of the framework
(`App/Views/Layouts/root.layout.view.php`).

## Getting started

1. Copy the environment configuration: `cp .env.example .env` (Windows: `copy .env.example .env`) and set
   `APP_DEBUG=true` in `.env` to see the details of errors.
2. Start the Docker services: `cd docker` and `docker compose up -d`. The database tables and the example data are created
   by the scripts in `docker/sql` when the database starts for the first time.
3. Allow the web server to store uploaded images: `chmod 777 public/uploads` (in the project root).
4. Open [http://localhost/](http://localhost/) and log in:
    - `admin` / `admin` – can edit and delete all posts and open the administration,
    - `user` / `user` – can edit and delete only own posts.

The Docker project is called `vaiicko_crud_example`. It uses the same ports (80, 3306, 8080) as a project based on the
framework, so stop the other project first (`docker compose down` in its `docker` directory).

> The example users are only for development. Never deploy them to a public server.

## Tests

There are two kinds of tests in `tests`:

- `tests/Framework` – the tests of the framework (the router, CSRF, models...),
- `tests/App` – the tests of **the rules of this application**. The application runs in the built-in PHP server
  (`php -S`), the tests send requests to it like a browser (`tests/Support/Browser.php`) and check the response and the
  data in the database: user A cannot edit or delete the post of user B (but the owner and the admin can), a GET request
  does not delete or save anything, a missing or invalid CSRF token prevents the write, the owner of a new post is the
  logged-in user and not a value sent in the form, a wrong type of input (`?page=abc`, `id[]=1`) ends with 400 and not
  with 500, and only an admin opens the administration.

Write the same kind of tests for the rules of your own application. A negative test ("user A cannot...") checks the
status code **and** the database, and it has a positive pair ("the owner can..."), otherwise it would pass also when
the operation does not work at all.

The tests of the application never use the database of the application, they delete its data. They use the database
`<MARIADB_DATABASE>_test` (or the one in the variable `TEST_DATABASE`), which is created by
`docker/sql/03-test-database.sh` when the database starts for the first time. If your database already exists, create
it by `docker compose exec db sh /docker-entrypoint-initdb.d/03-test-database.sh` (in the `docker` directory). Without
it, the tests of the application are skipped.

Run the tests in the web container, where the database is available: download PHPUnit 11
(`phpunit.phar` from [phpunit.de](https://phpunit.de)) into the project root and in the `docker` directory run

```
docker compose exec web php phpunit.phar
docker compose exec web php phpunit.phar --testsuite App      # only the tests of the application
```

`php tools/check-views.php` finds values printed in the views without `e()`. All of it runs in GitHub Actions on PHP 8.3,
8.5 and 8.6 on every push, together with `php tools/routes.php`, which lists all actions of the application with the allowed
HTTP methods (`save` and `delete` accept only POST). The check of the views is a helper lint, not a proof that the views
are safe (see the chapter about security in the documentation of the framework).

## Exercises

The exercises check that you understand why the example works, not only that it works. Answer first, then verify the
answer in the application or by a test.

1. **Predict the response.** User `user` is logged in and sends `POST ?c=post&a=delete` with the id of a post of `admin`
   and a valid CSRF token. What status code does the application return, and does the post still exist? What changes
   if the same request is sent by `admin` with the id of a post of `user`? And if `user` opens
   `?c=post&a=delete&id=1` in the address bar?
2. **Predict the response.** What happens with `?c=post&page=abc`, `?c=post&page=999` and `?c=post&page[]=1`? Why
   is one of them not an error?
3. **Find the broken rule.** Somebody "simplified" `PostController::save()`: the post is loaded by `Post::getOne($id)` and
   `requireOwner()` is called only in `edit()`, because "the user cannot open the form of a foreign post anyway".
   Which rule is broken, how would you exploit it (without the form) and which test in `tests/App` fails?
4. **Find the broken rule.** `AdminController::authorize()` returns `$this->user->isLoggedIn()` and the link to the
   administration is shown only to the admin. Why is hiding the link not enough?
5. **Write a negative test.** Add a test to `tests/App/PostRulesTest.php`: user `bob` cannot remove the image of the
   post of `alice` (the field `removeImage`). Check the status code and the database. Then delete the call of
   `requireOwner()` in `save()` and make sure your test fails.
6. **Write a negative test.** Add the property `userId` to `Post::$fillable` and run the tests. Which test fails and
   why? Explain the attack it prevents.
7. **Explain why the fix works.** Why does `#[AllowedMethods('POST')]` on `delete()` protect against a link
   `<img src="?c=post&a=delete&id=5">` on a foreign website, and why is the CSRF token needed in addition to it?
8. **Explain why the fix works.** `postInt('id', min: 1)` ends with 400 when the id is `abc`. What would happen with
   `(int)$request->post('id')`, and why would the response of that variant be misleading?
