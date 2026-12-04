<?php

/** @var \Framework\Support\LinkGenerator $link */
/** @var \Framework\Auth\AppUser $user */
/** @var \App\Models\User[] $users */
/** @var array<int, int> $postCounts */
?>

<h1 class="h3 mb-3">Administration</h1>
<p>
    This page is accessible only to users with the role <code>admin</code> (see <code>AdminController::authorize()</code>).
    An ordinary logged-in user gets the error 403.
</p>

<table class="table table-striped w-auto">
    <thead>
    <tr>
        <th scope="col">Login</th>
        <th scope="col">Role</th>
        <th scope="col" class="text-end">Posts</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($users as $item) : ?>
        <tr>
            <td><?= e($item->getLogin()) ?></td>
            <td><?= e($item->getRole()) ?></td>
            <td class="text-end"><?= e($postCounts[$item->getId()]) ?></td>
        </tr>
    <?php endforeach ?>
    </tbody>
</table>
