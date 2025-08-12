<?php
$stack_scripts = $stack_scripts ?? [];
?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js" integrity="sha384-ndDqU0Gzau9qJ1lfW4pNLlhNTkCfHzAVBReH9diLvGRem5+R9g2FzA8ZGN954O5Q" crossorigin="anonymous"></script>
<?php
// pengganti @stack('scripts')
foreach ($stack_scripts as $html) {
    echo $html, "\n";
}
?>
</body>
</html>