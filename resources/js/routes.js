const routesElement = document.getElementById('navigation-routes');

if (!routesElement) {
    throw new Error('Named route data is missing from the current page.');
}

export default JSON.parse(routesElement.textContent);
