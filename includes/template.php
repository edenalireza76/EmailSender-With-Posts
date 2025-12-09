<?php
if ( ! defined('ABSPATH') ) exit;
function cesv3_render_template($template,$vars=array()){
    foreach($vars as $k=>$v) $template = str_replace('{{'.$k.'}}',$v,$template);
    return $template;
}
