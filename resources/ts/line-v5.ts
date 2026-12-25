import {render} from './render';
const data=JSON.parse(document.getElementById('chart-data')!.textContent!);
render(document.getElementById('plot')!,data.points,data.colour,data.unit);
