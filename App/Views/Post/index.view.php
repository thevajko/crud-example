<?php

/** @var \App\Models\Post[] $posts */
/** @var int $page */
/** @var int $pages */
/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */
/** @var \Framework\Http\Csrf $csrf */
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <h1 class="h2 mb-0">Posts</h1>
    <?php if ($user->isLoggedIn()) : ?>
        <a class="btn btn-primary" href="<?= $link->url('post.add') ?>">+ Add a post</a>
    <?php else : ?>
        <span class="text-body-secondary">Log in to add posts.</span>
    <?php endif ?>
</div>

<?php if ($posts === []) : ?>
    <div class="alert alert-info">There are no posts yet.</div>
<?php endif ?>

<!-- Bootstrap grid: one card per row on phones, two on wider screens -->
<div class="row row-cols-1 row-cols-md-2 g-4">
    <?php foreach ($posts as $post) : ?>
        <?php $isOwner = $user->isLoggedIn() && $post->getUserId() === $user->getId(); ?>
        <div class="col">
            <article class="card h-100 shadow-sm">
                <?php if ($post->getImage() !== null) : ?>
                    <img class="card-img-top post-image" alt="Image of the post"
                         src="<?= e($link->asset('uploads/' . $post->getImage())) ?>">
                <?php endif ?>
                <div class="card-body">
                    <h2 class="card-subtitle h6 text-body-secondary mb-2">
                        <?= e($post->getAuthor()?->getLogin()) ?>
                        <?php if ($isOwner) : ?>
                            <span class="badge text-bg-primary">You</span>
                        <?php endif ?>
                        <?php if ($post->getAuthor()?->isAdmin()) : ?>
                            <span class="badge text-bg-secondary">admin</span>
                        <?php endif ?>
                    </h2>
                    <!-- Every value from the database is escaped by e(), nl2br() turns new lines into <br> after escaping -->
                    <p class="card-text"><?= nl2br(e($post->getText())) ?></p>
                </div>
                <div class="card-footer d-flex justify-content-between align-items-center">
                    <small class="text-body-secondary"><?= e($post->getCreatedAtText()) ?></small>
                    <?php if ($isOwner || ($user->isLoggedIn() && $user->isAdmin())) : ?>
                        <div class="btn-group btn-group-sm">
                            <a class="btn btn-outline-primary"
                               href="<?= $link->url('post.edit', ['id' => $post->getId()]) ?>">Edit</a>
                            <!-- Opens the confirmation dialog below, the id of the post is passed in data-post-id -->
                            <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal"
                                    data-bs-target="#deleteModal" data-post-id="<?= e($post->getId()) ?>">Delete
                            </button>
                        </div>
                    <?php endif ?>
                </div>
            </article>
        </div>
    <?php endforeach ?>
</div>

<?php if ($pages > 1) : ?>
    <nav class="mt-4" aria-label="Pages of posts">
        <ul class="pagination justify-content-center">
            <li class="page-item<?= $page === 1 ? ' disabled' : '' ?>">
                <a class="page-link" href="<?= $link->url('post.index', ['page' => $page - 1]) ?>">Previous</a>
            </li>
            <?php for ($i = 1; $i <= $pages; $i++) : ?>
                <li class="page-item<?= $i === $page ? ' active' : '' ?>">
                    <a class="page-link" href="<?= $link->url('post.index', ['page' => $i]) ?>"><?= (int)$i ?></a>
                </li>
            <?php endfor ?>
            <li class="page-item<?= $page === $pages ? ' disabled' : '' ?>">
                <a class="page-link" href="<?= $link->url('post.index', ['page' => $page + 1]) ?>">Next</a>
            </li>
        </ul>
    </nav>
<?php endif ?>

<?php if ($user->isLoggedIn()) : ?>
    <!-- One confirmation dialog for all posts (Bootstrap modal). Deleting changes data: a POST form with the CSRF token,
         never a link. public/js/script.js puts the id of the post into the hidden field when the dialog opens. -->
    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="post" action="<?= $link->url('post.delete') ?>">
                <?= $csrf->field() ?>
                <input type="hidden" name="id" value="">
                <div class="modal-header">
                    <h2 class="modal-title h5" id="deleteModalTitle">Delete the post?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">The post and its image will be deleted permanently.</div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Delete</button>
                </div>
            </form>
        </div>
    </div>
<?php endif ?>
