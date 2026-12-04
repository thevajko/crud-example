-- Example data. Users: admin / admin (role admin) and user / user (role user). Only the password hashes are stored,
-- a hash of your own password is created e.g. by: docker compose exec web php -r "echo password_hash('secret', PASSWORD_DEFAULT);"

INSERT INTO `users` (`id`, `login`, `password`, `role`)
VALUES (1, 'admin', '$2y$10$GRA8D27bvZZw8b85CAwRee9NH5nj4CQA6PDFMc90pN9Wi4VAWq3yq', 'admin'),
       (2, 'user', '$2y$10$V06srJcEDvNLq2jH.K8DyejsG/Fbi6GWEddeqR6C5G0kxdpCT.jeG', 'user');

INSERT INTO `posts` (`userId`, `text`, `createdAt`)
VALUES (1, 'Welcome to the example application. Log in as admin / admin or user / user and try to add, edit and delete posts.',
        NOW()),
       (2, 'This post belongs to the user "user". The admin can edit it too, other users only see it.',
        NOW() - INTERVAL 1 HOUR),
       (2, 'Try to save an empty post: the form is shown again with the error below the text field.',
        NOW() - INTERVAL 1 DAY),
       (1, 'Images are stored under random names by UploadedFile::storeSafely(). Try to upload a PHP file renamed to .png.',
        NOW() - INTERVAL 2 DAY),
       (2, 'Deleting is a POST form with a CSRF token in a Bootstrap modal dialog, not a link.',
        NOW() - INTERVAL 3 DAY),
       (1, 'The text is escaped by e(), so <b>HTML</b> and <script>alert("XSS")</script> are shown as text.',
        NOW() - INTERVAL 4 DAY),
       (2, 'There are 6 posts on one page. This one is on the second page of the list.',
        NOW() - INTERVAL 5 DAY),
       (1, 'The pagination uses Post::getCount(), limit and offset.',
        NOW() - INTERVAL 6 DAY);
