// AJAX forms, loaded on every page (layouts/default.php) after lib/submito
//
// Every <form data-submito="/actions/{name}/"> is validated in the browser and sent to that
// URL with fetch(). In PHP: the "ajax" prop of components/ui/form/form.php. Without
// JavaScript the form posts to its normal action.
//
// Response format: see actions/contact-form-ajax.php. Docs: https://submito.kreativan.dev

const { submito } = window;

for (const form of document.querySelectorAll("form[data-submito]")) {
	submito.newForm({ form, url: form.dataset.submito });

	// Each captcha question can be answered once: show the new one from the response
	form.addEventListener("submito:after", ({ detail }) => {
		for (const [name, question] of Object.entries(detail.response.data?.captcha ?? {})) {
			const input = form.elements.namedItem(name);
			const text = input?.labels?.[0]?.firstChild;
			if (!text || text.textContent.includes(question)) continue;
			text.textContent = text.textContent.replace(/\d+ \+ \d+/, question);
			input.value = "";
		}
	});
}
