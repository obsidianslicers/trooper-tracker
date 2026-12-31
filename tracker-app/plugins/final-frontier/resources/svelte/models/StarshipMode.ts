import { swapWordsIn, type WordList } from './WordSwapper';

export interface StarshipProps {
    off_key: string;
    words: WordList;
}

/**
 * Starship mode for one browser: on unless the trooper switched it off today. The page head
 * (head.blade.php) already set the html class before anything drew, so the page never flashes.
 */
export class StarshipMode {
    constructor(
        private readonly props: StarshipProps,
        private readonly storage: Pick<Storage, 'getItem' | 'setItem' | 'removeItem'>,
        private readonly reload: () => void,
    ) {}

    get isOn(): boolean {
        return this.storage.getItem(this.props.off_key) !== '1';
    }

    start(doc: Document): void {
        doc.documentElement.classList.toggle('ff-on', this.isOn);

        if (this.isOn) {
            swapWordsIn(doc.documentElement, this.props.words);
        }

        // The bar's buttons arrive as plain HTML on Svelte pages, so one listener serves them all.
        doc.addEventListener('click', (event) => {
            const button = (event.target as Element | null)?.closest<HTMLElement>('[data-ff-action]');

            if (button) {
                this.switch(button.dataset.ffAction === 'on');
            }
        });
    }

    switch(on: boolean): void {
        if (on) {
            this.storage.removeItem(this.props.off_key);
        } else {
            this.storage.setItem(this.props.off_key, '1');
        }

        // Reloading puts back every word exactly as the page wrote it.
        this.reload();
    }
}
