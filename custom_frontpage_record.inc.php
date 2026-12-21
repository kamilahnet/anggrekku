<?php
/**
 * Custom OPAC record list items
 * Change "0" value to "1" to enable field
 */
if ((int)($GLOBALS['sysconf']['template']['anggrek_enabled'] ?? 1) === 0) {
    require SB . 'template/default/custom_frontpage_record.inc.php';
    return;
}
$custom_fields['edition']       = array(1, __('Edition'));
$custom_fields['isbn_issn']     = array(1, __('ISBN/ISSN'));
$custom_fields['collation']     = array(1, __('Collation'));
$custom_fields['series_title']  = array(1, __('Series Title'));
$custom_fields['call_number']   = array(1, __('Call Number'));
