<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="theme-color" content="#062626">
	<meta name="robots" content="noindex,nofollow">
	<title><?= html_escape($title) ?></title>
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
	<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
	<link rel="stylesheet" href="<?= base_url('assets/css/app.css') ?>">
</head>
<body class="display-body text-white">
	<div class="display-shell">
		<div class="display-atmosphere" aria-hidden="true"></div>
		<main class="display-main w-full">
			<?php $this->load->view($content_view, isset($view_data) ? $view_data : array()); ?>
		</main>
	</div>
</body>
</html>
