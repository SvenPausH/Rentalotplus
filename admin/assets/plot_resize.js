window.addEventListener('resize', plotalot_resize);

function plotalot_resize() 
{
    if (typeof window.plotalot_resize_function != 'undefined')
        {
        window.plotalot_resize_function = null;
        clearTimeout(window.plotalot_resize_function);
        }
    window.plotalot_resize_function = setTimeout(plotalot_resize_chart,250);
}

function plotalot_resize_chart()
{
    if (typeof window.plotalot_chart_1_options != 'undefined')
        {
        window.plotalot_chart_1_options.width = document.getElementById('chart_1').clientWidth;
        window.plotalot_chart_1_options.height = document.getElementById('chart_1').clientHeight;
        window.plotalot_chart_1.draw(window.plotalot_chart_1_data, window.plotalot_chart_1_options);
        }
}