<!doctype html>
<html lang="id">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= html_escape($title) ?> · <?= KONFERNU_APP_NAME ?></title>
	<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
	<?php $this->load->view('layouts/styles'); ?>
</head>
<body class="app-print min-h-dvh bg-[var(--page)] text-[var(--ink)]">
	<?php $this->load->view($content_view, isset($view_data) ? $view_data : array()); ?>
</body>
</html>
