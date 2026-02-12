document.addEventListener('DOMContentLoaded', function() {
    if (!document.getElementById('rpf_info'))
        return;
    var option_str = document.getElementById('rpf_info').innerHTML;
    var options = JSON.parse(option_str);
    var last = options['last'];
    var url = '?option=com_rentalotplus&task=hc&entry='+last+'&format=raw&tmpl=component';
    if (typeof jQuery == 'function') 
        jQuery.ajax({url:url,type:'GET',timeout:1000})
    else 
        {
        var xhr=new XMLHttpRequest(); 
        xhr.open('GET', url); 
        xhr.send(null)
        }
});