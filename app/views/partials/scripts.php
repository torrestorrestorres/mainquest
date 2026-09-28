<?php
/*
 * Scripts at the very end of the page: all <mq-…> elements are parsed at this point,
 * so they render right when components.js defines them.
 * #page-ready ends the render blocking from <link rel="expect"> in partials/head.
 */
?>
<script src="<?= asset('components.js') ?>"></script>
<script src="<?= asset('effects.js') ?>"></script>
<script src="<?= asset('achievements.js') ?>"></script>
<template id="page-ready"></template>
