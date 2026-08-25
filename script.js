const form = document.querySelector("#asesoria");
const successMessage = form.querySelector(".form-success");
const formationButton = document.querySelector(".formation-cta");
const firstField = form.querySelector("input");

form.addEventListener("submit", (event) => {
  event.preventDefault();

  if (!form.checkValidity()) {
    form.reportValidity();
    return;
  }

  successMessage.hidden = false;
});

form.addEventListener("input", () => {
  successMessage.hidden = true;
});

formationButton.addEventListener("click", () => {
  form.scrollIntoView({ behavior: "smooth", block: "center" });
  window.setTimeout(() => firstField.focus(), 450);
});
