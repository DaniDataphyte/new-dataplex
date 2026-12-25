import {createApp, ref, onMounted, watch, h} from 'vue';
import {render, type Point} from './render';

const field = document.querySelector<HTMLElement>('.account-field');
if (field) {
    let seed = 548;
    const random = () => {
        seed = (1664525 * seed + 1013904223) >>> 0;
        return seed / 4294967296;
    };
    const dots = document.createDocumentFragment();
    for (let i = 0; i < 190; i++) {
        const dot = document.createElement('i');
        dot.style.left = random() * 100 + '%';
        dot.style.top = random() * 100 + '%';
        const values: Record<string, string> = {
            size: (2 + random() * 3.5) + 'px',
            alpha: String(.23 + random() * .35),
            period: (5 + random() * 6) + 's',
            phase: -random() * 12 + 's',
            dx: (random() * 18 - 9) + 'px',
            dy: (random() * 14 - 7) + 'px',
            'end-x': (random() * 12 - 6) + 'px',
        };
        for (const [key, value] of Object.entries(values)) dot.style.setProperty('--' + key, value);
        dots.append(dot);
    }
    field.append(dots);
}

for (const card of document.querySelectorAll<HTMLElement>('.mini-chart')) {
    const data = JSON.parse(card.querySelector('script')!.textContent!);
    render(card, data.points, data.colour, data.unit, true);
}

const host = document.querySelector<HTMLElement>('#chart-editor');
if (host) {
    const data = JSON.parse(document.getElementById('editor-data')!.textContent!);
    const title = document.querySelector<HTMLInputElement>('[name="title"]')!;
    const colour = document.querySelector<HTMLInputElement>('[name="colour"]')!;
    const release = document.querySelector<HTMLSelectElement>('[name="release_id"]')!;
    const choice = document.querySelector<HTMLSelectElement>('#chart-choice')!;
    function selectEdition() {
        const selected = choice.selectedOptions[0].dataset;
        if (selected.title) title.value = selected.title;
        if (selected.colour) colour.value = selected.colour;
        for (const input of [title, colour]) input.dispatchEvent(new Event('input'));
    }
    if (new URLSearchParams(location.search).has('chart')) selectEdition();
    choice.addEventListener('change', selectEdition);

    createApp({setup() {
        const heading = ref(title.value), tint = ref(colour.value), chosen = ref(release.value);
        const phone = ref(false), plot = ref<HTMLElement>();
        let dispose = () => {};
        function redraw() {
            dispose();
            dispose = render(plot.value!, data.releases[chosen.value], tint.value, data.unit);
        }
        title.addEventListener('input', () => heading.value = title.value);
        colour.addEventListener('input', () => tint.value = colour.value);
        release.addEventListener('change', () => chosen.value = release.value);
        onMounted(redraw);
        watch([chosen,tint], redraw);
        return () => h('section', {class:'editor-stage'}, [
            h('div', {class:'preview-toolbar'}, [
                h('strong','Live preview'),
                h('div', {role:'group','aria-label':'Preview width'}, [false,true].map(compact =>
                    h('button',{type:'button','aria-pressed':phone.value === compact,onClick:()=>phone.value=compact},compact?'Phone':'Full width')))
            ]),
            h('div',{class:['preview', {compact:phone.value}]},[
                h('h3',heading.value), h('small',data.unit), h('div',{ref:plot,class:'plot'}),
                h('img',{class:'publisher-mark',src:'/brand/v3/publisher.svg',alt:'Dataplex by Dataphyte'}),
                h('details',[h('summary','View chart data'), h('div',{class:'scroll'},[h('table',[
                    h('thead',[h('tr',['Series','Period',data.unit].map(text=>h('th',text)))]),
                    h('tbody',(data.releases[chosen.value] as Point[]).map(p=>h('tr',[p.series,p.period,p.value].map(text=>h('td',text)))))
                ])])])
            ])
        ]);
    }}).mount(host);
}
