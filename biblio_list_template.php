<?php
/**
 * Bibliographic List & Grid Item Template for Anggrek Public Template
 */
if ((int)($GLOBALS['sysconf']['template']['anggrek_enabled'] ?? 1) === 0) {
    require SB . 'template/default/biblio_list_template.php';
    return;
}

$label_cache = array();

if (!function_exists('biblio_list_format')) {
    function biblio_list_format($dbs, $biblio_detail, $n, $settings = array(), &$return_back = array())
    {
        global $label_cache, $sysconf;
        $output = '';

        $title = $biblio_detail['title'];
        $biblio_id = (int)$biblio_detail['biblio_id'];
        $kw = urlencode($settings['keywords'] ?? '');
        $detail_url = SWB . 'index.php?p=show_detail&id=' . $biblio_id . '&keywords=' . $kw;
        $cite_url = SWB . 'index.php?p=cite&id=' . $biblio_id . '&keywords=' . $kw;
        $marc_url = SWB . 'index.php?p=marc-download&id=' . $biblio_id;

        $images_loc = 'images/docs/' . $biblio_detail['image'];
        if (empty($biblio_detail['image'])) {
            $images_loc = 'images/default/image.png';
        }
        $thumb_url = './lib/minigalnano/createthumb.php?filename=' . urlencode($images_loc) . '&width=240';

        $notes = getNotes($dbs, $biblio_id);
        $custom_field = '';
        $grid_item_content = '';
        $i = 0;
        $expand = true;
        if (!empty($settings['enable_custom_frontpage']) && !empty($settings['custom_fields'])) {
            $custom_field = '<dl class="row text-sm mb-0">';
            foreach ($settings['custom_fields'] as $field => $field_opts) {
                if ($field_opts[0] == 1) {
                    $field_value = (trim($biblio_detail[$field] ?? '') !== '' ? $biblio_detail[$field] : '-');
                    $custom_field .= '<dt class="col-sm-4 text-muted">' . $field_opts[1] . '</dt><dd class="col-sm-8">' . $field_value . '</dd>';
                    $grid_item_content .= '<li class="list-group-item small d-flex justify-content-between"><span class="text-muted">' . $field_opts[1] . '</span><span class="font-weight-bold text-right">' . $field_value . '</span></li>';
                    $i++;
                }
            }
            $custom_field .= '</dl>';
        }
        if (empty($notes)) {
            $notes = $custom_field;
            $expand = false;
        }

        $availability = getAvailability($dbs, $biblio_id, $sysconf);
        $class_avail = ($availability > 0) ? '' : 'text-danger';

        $_authors = isset($biblio_detail['author']) ? $biblio_detail['author'] : biblio_list_model::getAuthors($dbs, $biblio_id, true);
        $_authors_string = '';
        if ($_authors) {
            if (!is_array($_authors)) {
                $_authors = explode('-', $_authors);
            }
            foreach ($_authors as $a) {
                $a = trim($a);
                if ($a === '') continue;
                $_authors_string .= '<a href="index.php?author=' . urlencode($a) . '&search=Search" itemprop="name" property="name" class="btn btn-outline-secondary btn-sm">' . $a . '</a>';
            }
        }

        $tplGlobal = $GLOBALS['sysconf']['template'] ?? [];
        $allowList = (int)($tplGlobal['anggrek_route_search_list'] ?? 1) === 1;
        $allowGrid = (int)($tplGlobal['anggrek_route_search_grid'] ?? 1) === 1;
        $citeOn = (int)($tplGlobal['anggrek_route_cite'] ?? 1) === 1;
        $memberOn = (int)($tplGlobal['anggrek_route_member'] ?? 1) === 1;

        $viewMode = $_POST['view'] ?? $_SESSION['LIST_VIEW'] ?? 'list';
        if ($allowList && !$allowGrid) {
            $viewMode = 'list';
        } elseif (!$allowList && $allowGrid) {
            $viewMode = 'grid';
        }

        if ($viewMode === 'list') :
            $output .= '<div id="card-' . $biblio_id . '" class="card item mb-4">';
            $output .= '<div class="card-body p-3 p-md-4">';
            $output .= '<div class="row align-items-start">';
            $output .= '<div class="col-4 col-md-2 mb-3 mb-md-0">';
            $output .= '<a href="' . $detail_url . '"><img loading="lazy" src="' . $thumb_url . '" alt="cover" class="img-fluid rounded shadow-sm ' . ($availability > 0 ? '' : 'not-available') . '" title="' . ($availability > 0 ? '' : __('Items is not available')) . '"/></a>';
            $output .= '</div>';
            $output .= '<div class="col-8 col-md-8">';
            $output .= '<h5 class="font-weight-bold mb-1"><a title="' . __('View record detail description for this title') . '" class="card-link text-dark" href="' . $detail_url . '">' . stripslashes(addEllipsis($title, 100)) . '</a></h5>';
            $output .= createButton($biblio_id, (string)$biblio_detail['title']);
            $output .= '<div class="d-flex authors flex-wrap py-2">' . $_authors_string . '</div>';
            $output .= '<p class="text-muted small mb-2">' . $notes . '</p>';
            $output .= '<div id="expand-' . $biblio_id . '" class="collapse py-2 collapse-detail">' . $custom_field . '</div>';
            $output .= '</div>';
            $output .= '<div class="col-12 col-md-2 mt-3 mt-md-0">';
            $output .= '<div class="card availability cursor-pointer mb-2">';
            $output .= '<div class="card-body pt-3 pb-2 px-1">';
            $output .= '<div class="d-flex availability-content flex-column">';
            $output .= '<span class="label">' . __('Availability') . '</span>';
            $output .= '<span class="value ' . $class_avail . '">' . $availability . '</span>';
            $output .= '</div>';
            if ($memberOn) {
                $output .= '<div class="add-to-chart add-to-chart-button align-items-center justify-content-center flex-column" data-biblio="' . $biblio_id . '">';
                $output .= '<span class="label">' . __('Add to basket') . '</span>';
                $output .= '<span class="value"><i class="fas fa-plus"></i></span>';
                $output .= '</div>';
            }
            $output .= '</div>';
            $output .= '</div>';
            $output .= '<a class="btn btn-outline-secondary btn-block btn-sm" href="' . $marc_url . '" title="Download detail data in MARC" target="_blank">' . __('MARC Download') . '</a>';
            if ($citeOn) {
                $output .= '<a class="btn btn-outline-secondary btn-block mt-1 btn-sm openPopUp citationLink" href="' . $cite_url . '" title="' . htmlspecialchars(str_replace('{title}', substr($title, 0, 50), __('Citation for: {title}')), ENT_QUOTES, 'UTF-8') . '" target="_blank">' . __('Cite') . '</a>';
            }
            $output .= '</div>';
            $output .= '</div>';
            if ($i > 0 && $expand) {
                $output .= '<div class="expand border-top mt-3 pt-2"><a id="btn-expand-' . $biblio_id . '" class="d-flex justify-content-center text-decoration-none text-muted small" data-toggle="collapse" href="#expand-' . $biblio_id . '" role="button" aria-expanded="false" aria-controls="expand-' . $biblio_id . '"><i class="fas fa-angle-double-down"></i></a></div>';
            }
            $output .= '</div>';
            $output .= '</div>';
        else :
            $output .= '<div class="col-6 col-md-3 px-2 grid-item">';
            $output .= '<div class="card p-0 mb-3 border shadow-sm" style="border-radius: 16px; overflow: hidden;">';
            $__ = '__';
            $title_cite = htmlspecialchars(str_replace('{title}', substr($title, 0, 50), __('Citation for: {title}')), ENT_QUOTES, 'UTF-8');
            $citeMenuItem = $citeOn ? "<a class=\"dropdown-item text-left px-3 openPopUp citationLink\" href=\"{$cite_url}\" title=\"{$title_cite}\">{$__('Cite')}</a>" : '';
            $basketMenuItem = $memberOn ? "<div class=\"dropdown-divider\"></div><a class=\"dropdown-item text-left px-3 add-to-chart-button\" data-biblio=\"{$biblio_id}\" href=\"#\">{$__('Add to basket')}</a>" : '';
            $output .= <<<HTML
<div class="grid-item--menu dropdown" style="position: absolute; top: 8px; right: 8px; z-index: 5;">
    <a class="dropdown-toggle btn btn-light btn-sm rounded-circle shadow-sm" role="button" data-toggle="dropdown" aria-expanded="false" data-display="static">
        <i class="fas fa-ellipsis-v"></i>
    </a>
    <div class="dropdown-menu dropdown-menu-right text-sm">
        <a class="dropdown-item text-left px-3" href="{$marc_url}">{$__('MARC Download')}</a>
        {$citeMenuItem}
        {$basketMenuItem}
    </div>
</div>
HTML;
            $output .= '<div class="p-4 d-flex justify-content-center align-items-center" style="background: var(--anggrek-bg);">';
            $output .= '<a href="' . $detail_url . '"><img loading="lazy" src="' . $thumb_url . '" class="img-fluid img-thumbnail shadow-sm ' . ($availability > 0 ? '' : 'not-available') . '" title="' . ($availability > 0 ? '' : __('Items is not available')) . '"/></a>';
            $output .= '</div>';
            $output .= '<div class="card-body p-3">';
            $output .= '<a href="' . $detail_url . '" class="small font-weight-bold text-dark text-decoration-none grid-item--title m-0">' . $title . '</a>';
            $output .= '</div>';
            $output .= '<ul class="list-group list-group-flush">';
            $output .= $grid_item_content;
            if ($availability < 1) {
                $output .= '<li class="list-group-item small text-danger text-center">' . __('Item Not Available') . '</li>';
            }
            $output .= '</ul>';
            $output .= '</div>';
            $output .= '</div>';
        endif;

        return $output;
    }
}

if (!function_exists('getNotes')) {
    function getNotes($dbs, $biblio_id)
    {
        $query = $dbs->query('SELECT notes FROM biblio WHERE biblio_id = ' . (int)$biblio_id);
        $data = $query->fetch_row();
        return addEllipsis($data[0] ?? '', 400);
    }
}

if (!function_exists('addEllipsis')) {
    function addEllipsis($string, $length, $end = '…')
    {
        $string = (string)($string ?? '');
        if (strlen($string) > $length) {
            $length -= strlen($end);
            $string = substr($string, 0, $length);
            $string .= $end;
        }
        return $string;
    }
}

if (!function_exists('getAvailability')) {
    function getAvailability($dbs, $biblio_id, $sysconf)
    {
        $biblio_id = (int)$biblio_id;
        $_item_q = $dbs->query('SELECT COUNT(*) FROM item WHERE biblio_id=' . $biblio_id);
        $_item_c = $_item_q->fetch_row();
        $_borrowed_q = $dbs->query('SELECT COUNT(*) FROM loan AS l INNER JOIN item AS i'
            . ' ON l.item_code=i.item_code WHERE l.is_lent=1 AND l.is_return=0 AND i.biblio_id=' . $biblio_id);
        $_borrowed_c = $_borrowed_q->fetch_row();
        return (int)$_item_c[0] - (int)$_borrowed_c[0];
    }
}

if (!function_exists('createButton')) {
    function createButton(int $biblio_id, string $title)
    {
        $memberOn = (int)($GLOBALS['sysconf']['template']['anggrek_route_member'] ?? 1) === 1;
        $detailCommentUrl = SWB . 'index.php?p=show_detail&id=' . $biblio_id . '#comment';
        if (class_exists('\SLiMS\Url') && method_exists('\SLiMS\Url', 'getSlimsBaseUri')) {
            $commentUrlCondition = (utility::isMemberLogin()
                ? \SLiMS\Url::getSlimsBaseUri('?p=show_detail&id=' . $biblio_id . '#comment')
                : \SLiMS\Url::getSlimsBaseUri('?p=member&destination=' . \SLiMS\Url::getSlimsBaseUri('?p=show_detail&id=' . $biblio_id . '#comment')->encode()));
        } else {
            $commentUrlCondition = (utility::isMemberLogin()
                ? $detailCommentUrl
                : SWB . 'index.php?p=member&destination=' . urlencode($detailCommentUrl));
        }

        list($comment, $bookmark, $share) = [
            __('Comment'),
            (in_array($biblio_id, $_SESSION['bookmark'] ?? []) ? __('Bookmarked') : __('Bookmark')),
            __('Share')
        ];

        $setBookmarked = trim(isset($_SESSION['bookmark'][$biblio_id]) ? 'bg-success text-white rounded-lg' : 'text-secondary');
        $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        $memberButtons = $memberOn ? <<<HTML
        <a href="{$commentUrlCondition}" class="text-decoration-none text-secondary font-weight-bold mr-2 py-1">
            <i class="far fa-comment-dots mr-1"></i>{$comment}
        </a>
        <a href="javascript:void(0)" data-id="{$biblio_id}" class="bookMarkBook text-decoration-none font-weight-bold mr-2 px-2 py-1 {$setBookmarked}">
            <i class="far fa-bookmark mr-1"></i><label id="label-{$biblio_id}" class="m-0 cursor-pointer">{$bookmark}</label>
        </a>
HTML : '';
        return <<<HTML
    <div class="d-flex flex-row flex-wrap text-xs my-1">
        {$memberButtons}
        <a href="javascript:void(0)" data-id="{$biblio_id}" data-title="{$safeTitle}" data-toggle="modal" data-target="#mediaSocialModal" class="text-decoration-none text-secondary font-weight-bold py-1">
            <i class="fas fa-share-alt mr-1"></i>{$share}
        </a>
    </div>
HTML;
    }
}
