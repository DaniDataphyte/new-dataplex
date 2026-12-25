import { init, use } from 'echarts/core';
import { LineChart } from 'echarts/charts';
import { GridComponent, LegendComponent, TooltipComponent } from 'echarts/components';
import { SVGRenderer } from 'echarts/renderers';
use([LineChart,GridComponent,LegendComponent,TooltipComponent,SVGRenderer]);
type Point={series:string,period:string,value:number};
export function render(el:HTMLElement, rows:Point[], colour:string, unit:string){
 const groups=new Map<string,Map<string,number>>();
 for(const p of rows){if(!groups.has(p.series)) groups.set(p.series,new Map());groups.get(p.series)!.set(p.period,p.value);}
 const periods=[...new Set(rows.map(p=>p.period))].sort((a,b)=>a.localeCompare(b,'en',{numeric:true}));
 const chart=init(el,undefined,{renderer:'svg'});
 chart.setOption({animation:false,textStyle:{fontFamily:'system-ui'},color:[colour,'#b78025','#5a68a1','#368c9b','#a55066'],legend:{type:'scroll',bottom:2},tooltip:{trigger:'axis',renderMode:'richText'},grid:{containLabel:true,left:10,right:16,top:45,bottom:48},xAxis:{type:'category',data:periods,boundaryGap:false},yAxis:{type:'value',name:unit,nameLocation:'end',nameTextStyle:{align:'left'},splitLine:{lineStyle:{color:'#e5ebe8'}}},series:[...groups].map(([name,values])=>({name,type:'line',symbolSize:8,lineStyle:{width:3},data:periods.map(x=>values.get(x)??null)}))});
 const observer=new ResizeObserver(()=>chart.resize());observer.observe(el);
 return ()=>{observer.disconnect();chart.dispose();};
}
