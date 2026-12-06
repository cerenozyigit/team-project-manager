</main>

<footer class="footer">
    <?php echo e($site_name); ?> &middot; Full Stack Development Group 5
</footer>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="<?php echo $root; ?>js/main.js"></script>
<?php if (isset($extra_js)) { ?>
    <script src="<?php echo $extra_js; ?>"></script>
<?php } ?>
</body>
</html>
