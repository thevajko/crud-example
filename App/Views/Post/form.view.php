<?php

use App\Controllers\PostController;

/** @var \App\Models\Post $post */
/** @var array<string, string> $errors Error messages indexed by the name of the form field */
/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Http\Csrf $csrf */
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <h1 class="h2 mb-4"><?= $post->getId() === null ? 'New post' : 'Edit the post' ?></h1>

        <?php if ($errors !== []) : ?>
            <div class="alert alert-danger">Please correct the errors in the form.</div>
        <?php endif ?>

        <!-- enctype="multipart/form-data" is required for the file upload. novalidate turns off the checks of the
             browser, so the validation on the server can be tried out (it must be done on the server anyway). -->
        <form method="post" action="<?= $link->url('post.save') ?>" enctype="multipart/form-data" novalidate>
            <?= $csrf->field() ?>
            <input type="hidden" name="id" value="<?= e($post->getId()) ?>">

            <div class="mb-3">
                <label for="text" class="form-label">Text</label>
                <!-- is-invalid marks the field with an error, invalid-feedback shows the message below the field -->
                <textarea id="text" name="text" rows="6" maxlength="<?= PostController::MAX_TEXT_LENGTH ?>"
                          class="form-control<?= isset($errors['text']) ? ' is-invalid' : '' ?>"
                          aria-describedby="textHelp" required><?= e($post->getText()) ?></textarea>
                <?php if (isset($errors['text'])) : ?>
                    <div class="invalid-feedback"><?= e($errors['text']) ?></div>
                <?php endif ?>
                <div id="textHelp" class="form-text">At most <?= PostController::MAX_TEXT_LENGTH ?> characters.</div>
            </div>

            <div class="mb-3">
                <label for="image" class="form-label">Image</label>
                <?php if ($post->getImage() !== null) : ?>
                    <div class="mb-2">
                        <img class="img-thumbnail post-thumbnail" alt="Current image of the post"
                             src="<?= e($link->asset('uploads/' . $post->getImage())) ?>">
                    </div>
                <?php endif ?>
                <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/gif,image/webp"
                       class="form-control<?= isset($errors['image']) ? ' is-invalid' : '' ?>" aria-describedby="imageHelp">
                <?php if (isset($errors['image'])) : ?>
                    <div class="invalid-feedback"><?= e($errors['image']) ?></div>
                <?php endif ?>
                <div id="imageHelp" class="form-text">
                    JPG, PNG, GIF or WEBP, at most 2 MB.<?= $post->getImage() !== null ? ' A new image replaces the current one.' : '' ?>
                </div>
                <?php if ($post->getImage() !== null) : ?>
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" id="removeImage" name="removeImage" value="1">
                        <label class="form-check-label" for="removeImage">Remove the current image</label>
                    </div>
                <?php endif ?>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary">Save</button>
                <a class="btn btn-outline-secondary" href="<?= $link->url('post.index') ?>">Cancel</a>
            </div>
        </form>
    </div>
</div>
