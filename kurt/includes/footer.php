<?php
// ============================================================
//  includes/footer.php — Site footer
//  Call: render_footer();
// ============================================================
function render_footer() {
    $in_pages = (strpos(str_replace('\\','/',__DIR__), '/pages') !== false
              || strpos(str_replace('\\','/',getcwd()), '/pages') !== false);
    $root = $in_pages ? '../' : '';
?>
</main>

<footer>
    <div class="footer-inner">
        <div class="footer-brand">
            <a href="<?php echo $root; ?>index.php" class="logo">
                Social<span style="color:#4f8ef7">Dir</span>
            </a>
            <p>Your comprehensive directory of the world's most influential social platforms and AI tools.</p>
        </div>
        <div class="footer-links">
            <a href="<?php echo $root; ?>index.php?cat=social">Social Networking</a>
            <a href="<?php echo $root; ?>index.php?cat=media">Media Sharing</a>
            <a href="<?php echo $root; ?>index.php?cat=ai">AI Tools</a>
            <a href="<?php echo $root; ?>index.php?cat=forums">Discussion Forums</a>
            <a href="<?php echo $root; ?>index.php?cat=professional">Professional</a>
            <a href="<?php echo $root; ?>pages/login.php">Sign In</a>
        </div>
    </div>
    <div class="footer-bottom">
        <span>&copy; <?php echo date('Y'); ?> SocialDir — All rights reserved</span>
        <span>Built with PHP &amp; MySQL</span>
    </div>
</footer>

</body>
</html>
<?php
} // end render_footer