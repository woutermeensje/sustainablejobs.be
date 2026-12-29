<script>
    // Toon de gekozen bestandsnaam in het uploadveld.
    document.querySelectorAll('.file-input').forEach((input) => {
        input.addEventListener('change', () => {
            const label = document.querySelector(`label[for="${input.id}"] [data-file-label]`);
            if (label && input.files.length) {
                label.textContent = input.files[0].name;
            }
        });
    });
</script>
