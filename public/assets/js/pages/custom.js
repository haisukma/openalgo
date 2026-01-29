document.querySelectorAll(".toggle-password").forEach((button) => {
    button.addEventListener("click", function () {
        const input = document.querySelector(this.dataset.target);
        if (input.type === "password") {
            input.type = "text";
            this.textContent = "Hide";
        } else {
            input.type = "password";
            this.textContent = "Show";
        }
    });
});
