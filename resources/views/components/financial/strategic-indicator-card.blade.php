@props(['indicator'])<x-financial.kpi-card :title="$indicator['name']" :value="number_format($indicator['value'],2,',','.')" :trend="$indicator['variation_percent']" />
