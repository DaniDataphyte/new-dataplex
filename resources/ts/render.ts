import { init, use } from 'echarts/core';
import { LineChart } from 'echarts/charts';
import { GridComponent, LegendComponent, TooltipComponent } from 'echarts/components';
import { LabelLayout } from 'echarts/features';
import { SVGRenderer } from 'echarts/renderers';

use([LineChart, GridComponent, LegendComponent, TooltipComponent, SVGRenderer, LabelLayout]);

export type Point = {series: string, period: string, value: number};
export function render(el: HTMLElement, rows: Point[], colour: string, unit: string, miniature = false) {
    const groups = new Map<string, Map<string, number>>();
    for (const point of rows) {
        if (!groups.has(point.series)) groups.set(point.series, new Map());
        groups.get(point.series)!.set(point.period, point.value);
    }
    const periods = [...new Set(rows.map(p => p.period))].sort((a,b) => a.localeCompare(b, 'en', {numeric:true}));
    const chart = init(el, undefined, {renderer:'svg'});
    const longestName = Math.max(0, ...Array.from(groups.keys(), name => name.length));
    const format = new Intl.NumberFormat('en', {notation:'compact', maximumFractionDigits:1});
    function draw() {
        const narrow = el.clientWidth < 450;
        const labelWidth = Math.min(110, longestName * 7 + 12);
        const labelSeries = !miniature && groups.size > 1 && el.clientWidth >= 280;
        chart.resize();
        chart.setOption({
            animation:false, textStyle:{fontFamily:'Nunito, sans-serif', color:'#274472'},
            color:[colour, '#aa6723', '#555db2', '#087f9b', '#a34f73', '#77832e'],
            legend:{show:!miniature, type:'scroll', bottom:0, left:0, right:0, icon:'circle', itemWidth:8, itemHeight:8},
            tooltip:{show:!miniature, trigger:'axis', confine:true, renderMode:'richText'},
            grid:{containLabel:true, left:miniature ? 4 : 8, right:labelSeries ? labelWidth + 12 : miniature ? 19 : 22, top:12, bottom:miniature ? 6 : 38},
            xAxis:{type:'category', data:periods, boundaryGap:false, axisLine:{lineStyle:{color:'#cbd7e4'}},
                axisTick:{show:false}, axisLabel:{hideOverlap:true, color:'#495d73', fontSize:narrow ? 10 : 12}},
            yAxis:{type:'value', splitNumber:miniature ? 3 : 4, axisLabel:{formatter:(value:number)=>format.format(value)},
                splitLine:{lineStyle:{type:'dashed', color:'#dae2ea'}}},
            aria:{description:unit},
            series:[...groups].map(([name,values])=>({name,type:'line',showSymbol:periods.length<14,
                endLabel:{show:labelSeries,formatter:() => name,width:labelWidth,overflow:'truncate',color:'#274472',fontSize:11},
                labelLayout:{moveOverlap:'shiftY'},
                symbol:'circle', symbolSize:miniature ? 5 : 7, lineStyle:{width:miniature ? 2 : 3},
                data:periods.map(period=>values.get(period) ?? null)}))
        });
    }
    draw();
    // Refresh label measurements when the self-hosted faces replace the fallback.
    const labelText = [unit, ...groups.keys(), ...periods].join(' ');
    void document.fonts.load('400 12px Nunito', labelText).then(() => {
        if (!chart.isDisposed()) draw();
    }).catch(() => {});
    const observer = new ResizeObserver(draw);
    observer.observe(el);
    return () => {observer.disconnect(); chart.dispose();};
}
