<!-- Admin Scripts -->
<script src="../assets/js/admin.js"></script>
<script>
    function toggleDropdown(e) {
        e.preventDefault();
        var dropdown = document.getElementById('formDropdown');
        if (dropdown.style.display === 'none') {
            dropdown.style.display = 'block';
        } else {
            dropdown.style.display = 'none';
        }
    }
</script>
