function rp_version(){return'20.03';}
jQuery(document).ready(function(){
jQuery('.rpd_clickable').on('click',rp_click_handler);
jQuery('.rpj_selectors select').on('change',rp_selector);
jQuery('.rpj_select_month select').on('change',rp_select_month);
jQuery('.rpj_button').on('click',rp_button);
jQuery('.rpj_btn_search').on('click',rp_ajax_search);
jQuery('.rpj_btn_book1_continue').on('click',rp_book1_form);
jQuery('.rpj_btn_enquiry_send').on('click',rp_enquiry_form);
jQuery('.rpj_reload_captcha').on('click',rp_reload_captcha);
jQuery('.rpj_button_toggler').on('click',rp_toggle_button);
jQuery('.rpj_terms_toggler').on('click',rp_toggle_terms);
jQuery('.rpj_window_open').on('click',rp_window_open);
jQuery('.rpj_date_from').each(rp_init_date_picker);
jQuery('.rpj_check_avail').each(rp_init_check_avail);
jQuery('.rpj-map-data').each(rp_map);
rp_init_number_buttons();
rp_init_tooltips();
rp_check_cookie();
if(jQuery('.rpj_timeout').length)
setTimeout("history.back();",900000);
});
function rp_select_month()
{
var unit_id=jQuery(this).attr('data-unit');
var month=jQuery(this).val();
jQuery('.rpdc_u'+unit_id).hide();
jQuery('#rpdc_'+unit_id+'_'+month).show();
}
function rp_click_handler()
{
if(typeof window.rpd_state=='undefined')
window.rpd_state=new Array();
unit_id=rp_get_unit_id(this);
if((window.rpd_state[unit_id]['state']==1)||(window.rpd_state[unit_id]['state']>=3))
{
window.rpd_state[unit_id]['state']=2;
window.rpd_state[unit_id]['start_element']=this;
var start_day=this.firstChild.innerHTML;
start_day=start_day.replace(/\D/g,'');
if(start_day.length==1)
start_day='0'+start_day;
var node=this;
while(node.nodeName!='TABLE'&&node.parentNode)
node=node.parentNode;
var table_id=node.id;
var start_year=table_id.substring(5,9);
var start_month=table_id.substring(10,12);
window.rpd_state[unit_id]['start_date']=start_year+'-'+start_month+'-'+start_day;
var hdr_id=table_id+'_hdr';
node=document.getElementById(hdr_id);
window.rpd_state[unit_id]['start_text']=start_day+' '+node.innerHTML;
window.rpd_state[unit_id]['end_date']=''
window.rpd_state[unit_id]['end_text']='';
window.rpd_state[unit_id]['price_text']='';
rp_set_text(window.rpd_state[unit_id]['state'],window.rpd_state[unit_id]['start_text'],window.rpd_state[unit_id]['end_text'],window.rpd_state[unit_id]['price_text']);
}
else
{
window.rpd_state[unit_id]['state']=3;
window.rpd_state[unit_id]['end_element']=this;
var end_day=this.firstChild.innerHTML;
end_day=end_day.replace(/\D/g,'');
if(end_day.length==1)
end_day='0'+end_day;
var node=this;
while(node.nodeName!='TABLE'&&node.parentNode)
node=node.parentNode;
var table_id=node.id;
var end_year=table_id.substring(5,9);
var end_month=table_id.substring(10,12);
window.rpd_state[unit_id]['end_date']=end_year+'-'+end_month+'-'+end_day;
var hdr_id=table_id+'_hdr';
node=document.getElementById(hdr_id);
window.rpd_state[unit_id]['end_text']=end_day+' '+node.innerHTML;
daily_get_availability(unit_id);
window.rpd_state[unit_id]['price_text']='<span class="rpd_check_loading">&nbsp;</span>';
rp_set_text(window.rpd_state[unit_id]['state'],window.rpd_state[unit_id]['start_text'],window.rpd_state[unit_id]['end_text'],window.rpd_state[unit_id]['price_text']);
}
}
function rp_set_text(state,start_text,end_text,price_text)
{
var text='';
switch(state)
{
case 1:
break;
case 2:
jQuery('td').removeClass('rpd_active_arrival');
jQuery('td').removeClass('rpd_active_depart');
jQuery(window.rpd_state[unit_id]['start_element']).addClass('rpd_active_arrival');
var rp_click_depart=Joomla.getOptions('rp_click_depart','');
text='<div class="rpd_selected_dates">'+rp_click_depart+'</div>';
rp_time_message(text);
break;
case 3:
jQuery(window.rpd_state[unit_id]['end_element']).addClass('rpd_active_depart');
text='<div class="rpd_selected_dates">'+start_text+' - '+end_text+'</div>'+price_text;
rp_show_message(text);
break;
case 4:
text='<div class="rpd_selected_dates">'+start_text+' - '+end_text+'</div>'+price_text;
rp_show_message(text);
break;
}
}
function daily_get_availability(unit_id)
{
if(window.rpd_state[unit_id]['start_date']>window.rpd_state[unit_id]['end_date'])
{
var t=window.rpd_state[unit_id]['start_date'];
window.rpd_state[unit_id]['start_date']=window.rpd_state[unit_id]['end_date'];
window.rpd_state[unit_id]['end_date']=t;
t=window.rpd_state[unit_id]['start_element'];
window.rpd_state[unit_id]['start_element']=window.rpd_state[unit_id]['end_element'];
window.rpd_state[unit_id]['end_element']=t;
jQuery(window.rpd_state[unit_id]['start_element']).removeClass('rpd_active_depart');
jQuery(window.rpd_state[unit_id]['start_element']).addClass('rpd_active_arrival');
jQuery(window.rpd_state[unit_id]['end_element']).removeClass('rpd_active_arrival');
jQuery(window.rpd_state[unit_id]['end_element']).addClass('rpd_active_depart');
t=window.rpd_state[unit_id]['start_text'];
window.rpd_state[unit_id]['start_text']=window.rpd_state[unit_id]['end_text'];
window.rpd_state[unit_id]['end_text']=t;
}
var date_from=rp_reformat_date(window.rpd_state[unit_id]['start_date']);
var date_to=rp_reformat_date(window.rpd_state[unit_id]['end_date']);
rp_set_cookie(unit_id,null,date_from,date_to,null);
var url='?option=com_rentalotplus&controller=check&task=ajax_get_availability&format=raw&tmpl=component&version=daily&datefrom='
+date_from+'&dateto='+date_to+'&unit_id='+unit_id;
jQuery.ajax({url:url,dataType:"text",type:"GET",
success:function(responseText,status,xhr){
window.rpd_state[unit_id]['price_text']=responseText;
if(responseText.indexOf('rpd_check_yes')!=-1)
window.rpd_state[unit_id]['state']=4;
rp_set_text(window.rpd_state[unit_id]['state'],window.rpd_state[unit_id]['start_text'],window.rpd_state[unit_id]['end_text'],window.rpd_state[unit_id]['price_text']);
jQuery('.rpj_button').on('click',rp_button);
},
error:function(xhr,status,error)
{rp_show_message('Ajax error: ['+status+'] '+error+xhr.responseText);}
});
}
function rp_get_unit_id(node)
{
while(node.nodeName!="TABLE"&&node.parentNode)
node=node.parentNode;
unit_id=node.id.substring(13);
if(typeof window.rpd_state[unit_id]!=='undefined')
return unit_id;
window.rpd_state[unit_id]=new Array();
window.rpd_state[unit_id]['state']=1;
window.rpd_state[unit_id]['start_date']='';
window.rpd_state[unit_id]['start_text']='';
window.rpd_state[unit_id]['end_date']='';
window.rpd_state[unit_id]['end_text']='';
window.rpd_state[unit_id]['price_text']='';
window.rpd_state[unit_id]['start_element']='';
window.rpd_state[unit_id]['end_element']='';
return unit_id;
}
function rp_reformat_date(input_date)
{
var yyyy=input_date.substring(0,4);
var yy=input_date.substring(2,4);
var mm=input_date.substring(5,7);
var dd=input_date.substring(8);
var input_date_format=Joomla.getOptions('rp_idf','10');
switch(input_date_format)
{
case'7':return dd+'-'+mm+'-'+yy;
case'8':return mm+'-'+dd+'-'+yy;
case'10':return input_date;
case'11':return dd+'.'+mm+'.'+yyyy;
case'12':return mm+'-'+dd+'-'+yyyy;
case'18':return dd+'-'+mm+'-'+yyyy;
}
}
function rp_show_message(message)
{
var msg_div=jQuery('#rp_js_msg1');
if(!msg_div.length)
msg_div=jQuery("<div>",{id:"rp_js_msg1","class":"rpd_js_msg_outer"}).appendTo(document.body);
msg_div.html('<div class="rpd_js_msg_inner">'+message+'</div>');
jQuery('#rp_js_msg1').addClass('rpd_js_msg_dark');
jQuery('#rp_js_msg1').on("click",function(event){
jQuery('#rp_js_msg1').removeClass('rpd_js_msg_dark');
setTimeout(function(){jQuery('#rp_js_msg1').remove();},1000);});
}
function rp_time_message(message)
{
var msg_div=jQuery('#rp_js_msg2');
if(!msg_div.length)
msg_div=jQuery("<div>",{id:"rp_js_msg2","class":"rpd_js_msg_outer"}).appendTo(document.body);
msg_div.html('<div class="rpd_js_msg_inner">'+message+'</div>');
setTimeout(function(){jQuery('#rp_js_msg2').remove();},1000);
}
function rp_ajax_search(event)
{
event.preventDefault();
jQuery('#rp_search_response').html('');
var form=jQuery('#rp_search_form');
var date_from=form.find('input[name="datefrom"]').val();
var date_to=form.find('input[name="dateto"]').val();
var nights=form.find('input[name="nights"]').val();
var currency=form.find('select[name="currency"]').val();
rp_set_cookie(null,currency,date_from,date_to,nights);
var form_data=jQuery('#rp_search_form').serialize();
var url='?option=com_rentalotplus&controller=usearch&task=ajax_search&format=raw&tmpl=component&'+form_data;
jQuery.ajax({url:url,dataType:"text",type:"GET",
success:function(responseText,status,xhr)
{
if(responseText.indexOf('rp_error')!=-1)
jQuery('#rp_search_response').html(responseText);
else
{
var form=jQuery('<form action="'+responseText+'" method="post"></form>');
form.append('<input name="option" value="com_rentalotplus">');
form.append('<input name="controller" value="usearch">');
form.append('<input name="task" value="search">');
form.appendTo('body');
form.submit();
}
},
error:function(xhr,status,error){jQuery('#rp_search_response').html('Ajax error: ['+status+'] '+error+xhr.responseText);}
});
}
function rp_init_check_avail()
{
var instance=jQuery(this).attr('data-inst');
if(typeof instance==='undefined')
instance='';
jQuery('#rp_book1_form select').on('change',function(event){rp_availability_change(event,instance);});
jQuery('#rp_book1_form select').on('change',rp_book1_replace_extras);
jQuery('#voucher_code').on('keyup',function(event){rp_availability_change(event,instance)});
jQuery('#datefrom'+instance+',#dateto'+instance).on('change',function(event){rp_availability_change(event,instance);});
jQuery('#datefrom'+instance+',#dateto'+instance).on('keyup',function(event){rp_availability_change(event,instance);});
jQuery('#nights'+instance).keyup(function(event){rp_availability_change(event,instance);});
jQuery('#nights'+instance).on('change',function(event){rp_availability_change(event,instance);});
rp_get_availability('detailed',instance);
}
function rp_availability_change(event,instance)
{
if(typeof instance==='undefined')
instance='';
jQuery('#rp_detailed_av_updating'+instance).css("display","block");
jQuery('#rp_detailed_av_price'+instance).css("display","none");
rp_get_availability('detailed',instance);
}
function rp_get_availability(version,instance)
{
if(typeof instance==='undefined')
{
instance='';
unit_id=0;
}
else
unit_id=instance.substring(1);
if((unit_id==0)&&(jQuery('#unit_id').length))
unit_id=jQuery('#unit_id').val();
var date_from=jQuery('#datefrom'+instance).val();
var currency=jQuery('#currency').val();
var url='?option=com_rentalotplus&controller=check&task=ajax_get_availability&format=raw&tmpl=component&version='+version
+'&datefrom='+date_from+'&currency='+currency+'&instance='+instance;
if(unit_id!=0)
url+='&unit_id='+unit_id;
var date_to=jQuery('#dateto'+instance).val();
if(typeof date_to!=='undefined')
url+='&dateto='+date_to;
var nights=jQuery('#nights'+instance).val();
if(typeof nights!=='undefined')
url+='&nights='+nights;
var voucher_code=jQuery('#voucher_code').val();
if(typeof voucher_code!=='undefined')
url+='&voucher_code='+voucher_code;
rp_set_cookie(unit_id,currency,date_from,date_to,nights);
jQuery.ajax({url:url,dataType:"text",type:"GET",
success:function(responseText,status,xhr)
{
jQuery('#rp_detailed_availability'+instance).html(responseText);
jQuery('.rpj_toggle_pop').on('click',function(){rp_toggle_info_pop(instance);});
},
error:function(xhr,status,error)
{jQuery('#rp_detailed_availability'+instance).html('Ajax error: ['+status+'] '+error+xhr.responseText);}
});
var url='?option=com_rentalotplus&controller=check&task=ajax_sync_in&format=raw&tmpl=component';
jQuery.ajax({url:url,dataType:"text",type:"GET",timeout:1000});
}
function rp_book1_replace_extras()
{
var unit_id=jQuery('#unit_id').val();
var currency=jQuery('#currency').val();
var url='?option=com_rentalotplus&controller=booking&task=ajax_get_extras&format=raw&tmpl=component&unit_id='+unit_id+'&currency='+currency;
jQuery.ajax({url:url,dataType:"text",type:"GET",
success:function(responseText,status,xhr){
jQuery('#rp_book1_extra_details').html(responseText);
rp_init_number_buttons();
},
error:function(xhr,status,error){
jQuery('#rp_book1_extra_details').html('Ajax error: ['+status+'] '+error+xhr.responseText);
}
});
}
function rp_toggle_info_pop(instance)
{
if(typeof instance==='undefined')
instance='';
if(jQuery('#rp_info_pop'+instance).css('display')=='none')
{
jQuery('#rp_info_pop'+instance).css('display','block');
jQuery('body').on('click.book1',function(){
if(typeof book1_detail_click_count==='undefined')
{
book1_detail_click_count=1;
return false;
}
else
{
jQuery('.rp_info_pop').css('display','none');
jQuery('body').off('click.book1');
delete book1_detail_click_count;
}
});
}
else
jQuery('#rp_info_pop'+instance).css('display','none');
}
function rp_enquiry_form(event)
{
event.preventDefault();
if(typeof window.rp_enquiry_sent!='undefined')
return;
window.rp_enquiry_sent=true;
jQuery('#enq_sending').css('display','inline');
var form=jQuery('#rp_enquiry_form');
var date_from=form.find('input[name="datefrom"]').val();
var date_to=form.find('input[name="dateto"]').val();
var nights=form.find('input[name="nights"]').val();
rp_set_cookie(null,null,date_from,date_to,nights);
var form_data=jQuery('#rp_enquiry_form').serialize();
var url='?format=raw&tmpl=component&'+form_data;
jQuery.ajax({url:url,dataType:"text",type:"GET",
success:function(responseText,status,xhr)
{
if((responseText.indexOf('div class="rp_page"')!=-1)&&(jQuery('.rp_page').length))
{
jQuery('.rp_page').html(responseText);
scroll(0,0);
}
else
{
jQuery('#rp_enquiry_form_div').html(responseText);
jQuery('.rpj_btn_enquiry_send').on('click',rp_enquiry_form);
jQuery('.rpj_button_toggler').on('click',rp_toggle_button);
jQuery('.rpj_window_open').on('click',rp_window_open);
jQuery('.rpj_reload_captcha').on('click',rp_reload_captcha);
jQuery('.rpj_selectors select').on('change',rp_selector);
jQuery('.rpj_terms_toggler').on('click',rp_toggle_terms);
rp_init_date_picker();
if(document.getElementById('g-recaptcha'))
grecaptcha.render('g-recaptcha');
if(document.getElementById('h-captcha'))
hcaptcha.render('h-captcha');
delete window.rp_enquiry_sent;
}
},
error:function(xhr,status,error)
{jQuery('#rp_enquiry_form_div').html('Ajax error: ['+status+'] '+error+xhr.responseText);}
});
}
function rp_book1_form(event)
{
event.preventDefault();
var form_data=jQuery('#rp_book1_form').serialize();
var url='?format=raw&tmpl=component&'+form_data;
jQuery.ajax({url:url,dataType:"text",type:"GET",
success:function(responseText,status,xhr)
{
if(responseText=='...')
{
jQuery('#rp_book1_form input[name=task]').val('book1')
jQuery('#rp_book1_form').submit();
}
else if((responseText.indexOf('div class="rpj_replace')!=-1)&&(jQuery('.rp_page').length))
{
jQuery('.rp_page').html(responseText);
rp_init_number_buttons();
jQuery('.rpj_button_toggler').on('click',rp_toggle_button);
jQuery('.rpj_terms_toggler').on('click',rp_toggle_terms);
jQuery('.rpj_window_open').on('click',rp_window_open);
scroll(0,0);
}
else
{
jQuery('#rp_book1_main').html(responseText);
var pos=jQuery('.rp_book_details').position().top+jQuery('.rp_book_details').outerHeight(true);
jQuery('.rpj_button_toggler').on('click',rp_toggle_button);
rp_init_number_buttons();
window.scrollTo(0,pos);
}
},
error:function(xhr,status,error)
{jQuery('#rp_book1_main').html('Ajax error: ['+status+'] '+error+xhr.responseText);}
});
}
function rp_toggle_button()
{
if(this.checked)
jQuery('.rpj_toggled_button').prop('disabled',false);
else
jQuery('.rpj_toggled_button').prop('disabled',true);
}
function rp_toggle_terms()
{
if(jQuery('#rpj_toggled_terms').is(':visible'))
jQuery('#rpj_toggled_terms').slideUp();
else
jQuery('#rpj_toggled_terms').slideDown();
}
function rp_init_date_picker()
{
var instance=jQuery(this).attr('data-inst');
if(typeof instance==='undefined')
instance='';
var option_str=jQuery('#rp-script-date-options').text();
var options=JSON.parse(option_str);
jQuery.datepicker.setDefaults(options);
jQuery('#datefrom'+instance).datepicker(
{
onSelect:function(selectedDate,inst)
{
var mindate=jQuery.datepicker.parseDate(jQuery.datepicker._defaults.dateFormat,jQuery(this).val());
mindate.setDate(mindate.getDate()+1);
jQuery('#dateto'+instance).datepicker('option','minDate',mindate);
jQuery(this).trigger('change');
}
});
jQuery('#dateto'+instance).datepicker(
{
beforeShow:function(el,inst)
{
var dateto=jQuery.datepicker.parseDate(jQuery.datepicker._defaults.dateFormat,jQuery('#datefrom'+instance).val());
if(dateto===null)
return;
dateto.setDate(dateto.getDate()+1);
jQuery(this).datepicker('option','minDate',dateto);
}
});
var date_picker_size=Joomla.getOptions('rp_dps','12');
jQuery('.ui-datepicker').css('font-size',parseInt(date_picker_size));
jQuery('.ui-datepicker').addClass("notranslate");
}
function rp_init_tooltips()
{
jQuery('.rp_tip_container').remove();
jQuery('.rpdTooltip').off('mouseenter mouseleave');
jQuery('.rpdTooltip').hover(rp_hover_in,rp_hover_out);
}
function rp_hover_in()
{
if(jQuery(this).data('lad-title'))
var content=jQuery(this).data('lad-title');
else
{
var content=jQuery(this).attr('title');
jQuery(this).data('lad-title',content);
jQuery(this).removeAttr('title');
}
var parent_offset=jQuery(this).offset();
var half_parent_width=jQuery(this).outerWidth()/2;
var window_width=jQuery(window).width();
var html='<div class="rp_tip_container"><div class="rp_tip_outer"><div class="rp_tip_inner">';
html+=content+'</div></div><span class="rp_tip_arrow"></span></div>';
var new_element=jQuery(html);
jQuery('body').append(new_element);
var popup_width=new_element.outerWidth();
var popup_height=new_element.outerHeight();
var half_popup_width=popup_width/2;
var margin_left=half_popup_width-half_parent_width;
var margin_top=popup_height+10;
if((parent_offset.left+half_popup_width+half_parent_width)>window_width)
margin_left+=((parent_offset.left+half_popup_width+half_parent_width+1)-window_width);
if(margin_left>parent_offset.left)
margin_left=parent_offset.left;
new_element.css(parent_offset);
new_element.css('margin-left','-'+margin_left+'px');
new_element.css('margin-top','-'+margin_top+'px');
new_element.find('.rp_tip_arrow').css('left','calc(50% - 5px)');
new_element.fadeIn(100);
}
function rp_hover_out()
{
jQuery('.rp_tip_container').remove();
}
function rp_window_open(event)
{
event.preventDefault();
var link=jQuery(this).attr('href');
window.open(link,'rp_terms','width=640,height=480,scrollbars=1,location=0,menubar=0,resizable=1');
}
function rp_selector()
{
if(this.name=='currency')
rp_context_jump('',0,0,0,this.value);
if(this.name=='unit_id')
rp_context_jump('',this.value);
}
function rp_reload_captcha()
{
var src=jQuery('#captcha_img').attr('src');
src=src.split('&r=')[0]+'&r='+Math.random();
jQuery('#captcha_img').attr('src',src);
}
function rp_button()
{
var b=jQuery(this);
var page=b.attr('data-page');
var unit=b.attr('data-unit');
var from=b.attr('data-from');
var to=b.attr('data-to');
rp_context_jump(page,unit,from,to,null);
}
function rp_context_jump(page,unit_id,date_from,date_to,currency)
{
rp_set_cookie(unit_id,currency,date_from,date_to,null);
switch(page)
{
case'':
location.reload();
break;
case'no_unit':
if(window.location.href.indexOf('&unit')!=-1)
location=window.location.href.split('&unit')[0];
else
location=window.location.href.split('?unit')[0];
break;
case'enq':
location=Joomla.getOptions('rp_enq_url','');
break;
case'book':
location=Joomla.getOptions('rp_book_url','');
break;
default:
location=page;
}
}
function rp_set_cookie(unit_id,currency,date_from,date_to,nights)
{
var contents=rp_get_cookie('rp_');
if(contents=='x')
contents='rp,0,x,x,x,x';
var parts=contents.split(',');
var current_unit_id=parts[1];
var current_currency=parts[2];
var current_date_from=parts[3];
var current_date_to=parts[4];
var current_nights=parts[5];
if((typeof unit_id!=='undefined')&&(unit_id))
current_unit_id=unit_id;
if((typeof currency!=='undefined')&&(currency))
current_currency=currency;
if((typeof date_from!=='undefined')&&(date_from))
current_date_from=date_from;
if((typeof date_to!=='undefined')&&(date_to))
{
current_date_to=date_to;
current_nights='x';
}
if((typeof nights!=='undefined')&&(nights))
{
current_nights=nights;
current_date_to='x';
}
document.cookie='rp_=rp,'+current_unit_id+','+current_currency+','+current_date_from+','+current_date_to+','+current_nights+';path=/;SameSite=Strict;';
}
function rp_get_cookie(name)
{
var name_eq=name+"=";
var ca=document.cookie.split(';');
for(var i=0;i<ca.length;i++)
{
var c=ca[i];
while(c.charAt(0)==' ')
c=c.substring(1,c.length);
if(c.indexOf(name_eq)==0)
return c.substring(name_eq.length,c.length);
}
return'x';
}
function rp_check_cookie()
{
var value=rp_get_cookie('rp_');
if(value.substring(0,2)=='rp')
return;
document.cookie='rp_=rp,0,x,x,x,x;path=/;SameSite=Strict;';
value=rp_get_cookie('rp_');
if(value=='rp,0,x,x,x,x')
return;
var html='<div class="rp_footer_msg">'+Joomla.JText._('COM_RENTALOTPLUS_COOKIE_BLOCKED')+'</div>';
var new_element=jQuery(html);
jQuery('body').append(new_element);
}
function rp_number_button(event)
{
event.preventDefault();
var div=jQuery(this).parent();
var input=jQuery(this).parent().find('input');
var value=parseInt(input.val());
if(isNaN(value)||(value>div.attr('data-max'))||(value<div.attr('data-min')))
value=div.attr('data-min')*1;
var old_value=value;
div.find('button').prop('disabled',false);
if(jQuery(this).text()=='+')
{
if(value<div.attr('data-max'))
value+=1;
if(value>=div.attr('data-max'))
jQuery(this).prop('disabled',true);
}
else
{
if(value>div.attr('data-min'))
value-=1;
if(value<=div.attr('data-min'))
jQuery(this).prop('disabled',true);
}
input.val(value);
if(old_value!=value)
input.trigger('change');
}
function rp_init_number_buttons()
{
jQuery('.rp_ne button').off('click',rp_number_button);
jQuery('.rp_ne button').on('click',rp_number_button);
}
function rp_map()
{
var map_id_attr=jQuery(this).attr('id');
var map_id=map_id_attr.substring(7);
var map_str=jQuery(this).text();
if(typeof window.map_data==='undefined')
window.map_data=new Array();
window.map_data[map_id]=JSON.parse(map_str);
jQuery('#'+'rp_map_'+map_id).height(window.map_data[map_id]['height']);
jQuery('#'+'rp_map_'+map_id).width(window.map_data[map_id]['width']);
if(window.map_data[map_id]['api']=='1')
rp_google_map(map_id);
if(window.map_data[map_id]['api']=='2')
rp_mapbox_map(map_id);
}
function rp_google_map(map_id)
{
if(typeof(google)==='undefined')
{
jQuery('#'+'rp_map_'+map_id).text('The Google Maps Javascript failed to load');
return;
}
var map_options={center:{lat:parseFloat(window.map_data[map_id]['latitude']),lng:parseFloat(window.map_data[map_id]['longitude'])},zoom:parseInt(window.map_data[map_id]['zoom']),mapTypeId:google.maps.MapTypeId.ROADMAP};
var map_object=new google.maps.Map(document.getElementById('rp_map_'+map_id),map_options);
var iw=new google.maps.InfoWindow();
for(var i=0;i<window.map_data[map_id]['markers'].length;i++)
{
var marker_data=window.map_data[map_id]['markers'][i];
var marker_options={rp_map_id:map_id,rp_marker_id:i,position:{lat:parseFloat(marker_data['latitude']),lng:parseFloat(marker_data['longitude'])},map:map_object,title:marker_data['name']}
marker=new google.maps.Marker(marker_options);
google.maps.event.addListener(marker,'click',function(){
var map_id=this.rp_map_id;
var marker_id=this.rp_marker_id;
var content=window.map_data[map_id]['markers'][marker_id]['content'];
iw.setContent(content);
iw.open(map_object,this);
setTimeout(function(){jQuery('.rpj_button').on('click',rp_button);},500);
});
}
}
function rp_mapbox_map(map_id)
{
if(typeof(mapboxgl)==='undefined')
{
jQuery('#'+'rp_map_'+map_id).text('The MapBox Javascript failed to load');
return;
}
mapboxgl.accessToken=window.map_data[map_id]['key'];
var map_object=new mapboxgl.Map({container:'rp_map_'+map_id,style:'mapbox://styles/mapbox/streets-v12',center:[parseFloat(window.map_data[map_id]['longitude']),parseFloat(window.map_data[map_id]['latitude'])],zoom:parseInt(window.map_data[map_id]['zoom'])});
for(var i=0;i<window.map_data[map_id]['markers'].length;i++)
{
var marker_data=window.map_data[map_id]['markers'][i];
var content=marker_data['content'];
var popup=new mapboxgl.Popup({offset:0,maxWidth:'none',closeButton:false}).setHTML(content);
var marker=new mapboxgl.Marker().setLngLat([parseFloat(marker_data['longitude']),parseFloat(marker_data['latitude'])])
.setPopup(popup)
.addTo(map_object);
popup.on('open',()=>{jQuery('.rpj_button').on('click',rp_button);});
}
}