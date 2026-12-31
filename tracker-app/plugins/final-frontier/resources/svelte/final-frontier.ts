import { StarshipMode, type StarshipProps } from './models/StarshipMode';

declare global {
    interface Window {
        __finalFrontier?: boolean;
    }
}

const root = document.getElementById('final-frontier-props');

if (root && !window.__finalFrontier) {
    window.__finalFrontier = true;
    const props = JSON.parse(root.dataset.props ?? '{}') as StarshipProps;
    new StarshipMode(props, window.localStorage, () => window.location.reload()).start(document);
}
