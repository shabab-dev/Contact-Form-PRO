
document.addEventListener("click", function (e) {
    if (e.target.closest(".copy-text button")) {
        const wrapper = e.target.closest(".copy-text");
        const input = wrapper.querySelector("input.text");

        input.select();
        document.execCommand("copy");
        window.getSelection().removeAllRanges();

        wrapper.classList.add("active");
        setTimeout(() => wrapper.classList.remove("active"), 2000);
    }
});

