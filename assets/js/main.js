// Owner: Fares (branch: auth-layout)

document.querySelectorAll('[data-dismiss="flash"]').forEach(function (button) {
    button.addEventListener('click', function () {
        button.closest('.alert').remove();
    });
});
