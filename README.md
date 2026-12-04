# Vaííčko CRUD example

A complete example application built on the framework [Vaííčko](https://github.com/thevajko/vaiicko) (version 4), created
for the subject Development of intranet and internet applications (VAII) at the
[Faculty of Management Science and Informatics](https://www.fri.uniza.sk/), [University of Žilina](https://www.uniza.sk/).

It is a list of posts: everybody can read the posts, logged-in users can add them and only the author of a post (or an
admin) can edit or delete it. The example shows the recommended way of working with the framework in one place. Take the
practices from it into your own project, not whole files.

The documentation of the framework (in Slovak) is in the
[`docs` directory of the framework](https://github.com/thevajko/vaiicko/tree/v4/docs), see especially the chapters about
forms, file upload, authentication, authorization and security.

## What it demonstrates

| File | What you find there |
|---|---|
| `App/Controllers/PostController.php` | `authorize()` (the list is public), the check of the owner of a post, `#[AllowedMethods('POST')]` for actions that change data, validation with errors at the form fields, POST → redirect → GET with flash messages, image upload with `UploadedFile::validate()` and `storeSafely()`, pagination with `getCount()`, `limit` and `offset` |
| `App/Models/Post.php` | `$fillable` (protection against mass assignment), the relation to the author (`getOneRelated()`) |
| `App/Models/User.php`, `App/Auth/DbAuthenticator.php` | login of users from the database |
| `App/Views/Post/index.view.php` | Bootstrap cards and grid, escaping with `e()`, buttons by permissions, pagination, a modal dialog with the delete form (POST + CSRF token) |
| `App/Views/Post/form.view.php` | one form for adding and editing, Bootstrap validation classes (`is-invalid`, `invalid-feedback`), the entered values shown again, file upload, removing the image |
| `public/js/script.js` | the modal dialog filled by JavaScript without inline handlers (allowed by the Content-Security-Policy) |
| `docker/sql/01-schema.sql`, `02-data.sql` | tables `users` and `posts`, example users and posts |

The pages use [Bootstrap 5](https://getbootstrap.com/docs/5.3/), which is included in the layout of the framework
(`App/Views/Layouts/root.layout.view.php`).

## Getting started

1. Copy the environment configuration: `cp .env.example .env` (Windows: `copy .env.example .env`).
2. Start the Docker services: `cd docker` and `docker compose up -d`. The database tables and the example data are created
   by the scripts in `docker/sql` when the database starts for the first time.
3. Allow the web server to store uploaded images: `chmod 777 public/uploads` (in the project root).
4. Open [http://localhost/](http://localhost/) and log in:
    - `admin` / `admin` – can edit and delete all posts,
    - `user` / `user` – can edit and delete only own posts.

The Docker project is called `vaiicko_crud_example`. It uses the same ports (80, 3306, 8080) as a project based on the
framework, so stop the other project first (`docker compose down` in its `docker` directory).

> The example users are only for development. Never deploy them to a public server.

## Tests

`phpunit` runs the tests of the framework (`tests`), `php tools/check-views.php` finds values printed in the views without
`e()`. Both run in GitHub Actions on PHP 8.3 and 8.6 on every push, together with `php tools/routes.php`, which lists all actions of the
application with the allowed HTTP methods (`save` and `delete` accept only POST). The check of the views is a helper lint, not a proof that the views are
safe (see the chapter about security in the documentation of the framework).
