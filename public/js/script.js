/**
 * Returns the CSRF token of the current page (from <meta name="csrf-token"> in the layout).
 *
 * The framework requires the token for all requests that can change data (POST, PUT, PATCH, DELETE). Forms send it
 * in a hidden field (<?= $csrf->field() ?>), fetch() requests must send it in the X-CSRF-Token header, e.g.:
 *
 *   fetch(url, {
 *       method: 'POST',
 *       headers: {'Content-Type': 'application/json', 'X-CSRF-Token': csrfToken()},
 *       body: JSON.stringify(data)
 *   });
 *
 * @returns {string} The CSRF token, or an empty string if the page does not contain it.
 */
function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

/**
 * Asks for a confirmation before a form with the attribute data-confirm is submitted, e.g.
 * <form method="post" action="..." data-confirm="Delete this post?">.
 *
 * The handler is attached here, not by onclick="..." in HTML: inline JavaScript is forbidden by the
 * Content-Security-Policy of the application (see App\Configuration::framework()).
 */
document.addEventListener('submit', (event) => {
    const message = event.target.dataset?.confirm;
    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});

/**
 * The confirmation dialog for deleting a post (Bootstrap modal #deleteModal in App/Views/Post/index.view.php).
 * The Delete button of each post has data-post-id; when the dialog opens, the id is copied into the hidden field
 * of the delete form in the dialog. Bootstrap passes the clicked button in event.relatedTarget.
 */
document.addEventListener('show.bs.modal', (event) => {
    const postId = event.relatedTarget?.dataset?.postId;
    const field = event.target.querySelector('input[name="id"]');
    if (postId && field) {
        field.value = postId;
    }
});
