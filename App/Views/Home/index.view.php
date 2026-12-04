<?php

/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */
?>

<div class="p-4 p-md-5 mb-4 bg-body-tertiary rounded-3">
    <h1 class="display-6">Vaííčko CRUD example</h1>
    <p class="lead">
        A complete example application built on the framework <strong>Vaííčko</strong>
        <?= e(Framework\Core\App::VERSION) ?>: posts that everybody can read, logged-in users can add and only their
        authors (or an admin) can edit and delete.
    </p>
    <a class="btn btn-primary btn-lg" href="<?= $link->url('post.index') ?>">Show the posts</a>
    <?php if (!$user->isLoggedIn()) : ?>
        <a class="btn btn-outline-secondary btn-lg" href="<?= $link->url('auth.login') ?>">Log in</a>
    <?php endif ?>
</div>

<div class="row g-4">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="card-title h5">Try it</h2>
                <p class="card-text">Log in as one of the example users and see what each of them can do:</p>
                <ul class="list-group list-group-flush mb-3">
                    <li class="list-group-item"><code>admin</code> / <code>admin</code> – can edit and delete all posts and open the administration</li>
                    <li class="list-group-item"><code>user</code> / <code>user</code> – can edit and delete only own posts</li>
                </ul>
                <p class="card-text small text-body-secondary">
                    The users are created by <code>docker/sql/02-data.sql</code>. They are only for development, never
                    deploy them to a public server.
                </p>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <h2 class="card-title h5">Where to look</h2>
                <ul class="mb-0">
                    <li><code>App/Controllers/PostController.php</code> – authorization, owner check, validation,
                        POST&nbsp;→&nbsp;redirect&nbsp;→&nbsp;GET with flash messages, image upload, pagination</li>
                    <li><code>App/Models/Post.php</code> – <code>$fillable</code>, relation to the author</li>
                    <li><code>App/Views/Post/*.view.php</code> – Bootstrap cards, form validation, modal dialog,
                        pagination, escaping with <code>e()</code></li>
                    <li><code>public/js/script.js</code> – the modal dialog without inline JavaScript (CSP)</li>
                    <li><code>docker/sql/*.sql</code> – tables and example data</li>
                </ul>
            </div>
        </div>
    </div>
</div>
