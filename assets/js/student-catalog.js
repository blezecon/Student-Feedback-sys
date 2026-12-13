(() => {
    const form = document.getElementById('search').form;
    const results = document.getElementById('catalog-results');
    let timer, request;

    form.addEventListener('input', () => {
        clearTimeout(timer);
        request?.abort();
        timer = setTimeout(async () => {
            request = new AbortController();
            const url = new URL(location.href);
            url.search = new URLSearchParams(new FormData(form));
            try {
                const response = await fetch(url, { signal: request.signal });
                if (!response.ok || response.redirected) return location.assign(url);
                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                results.replaceChildren(...page.getElementById('catalog-results').children);
                history.replaceState(null, '', url);
            } catch (error) {
                if (error.name !== 'AbortError') location.assign(url);
            }
        }, 250);
    });
})();
