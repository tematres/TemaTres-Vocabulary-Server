<?php
require "config.tematres.php";

require_once T3_ABSPATH . 'common/include/vocabularyservices.php';

// If tterm_id isset, is a foreing term
// falta elegir entre 3 tipos de fuente de metadata: tema_id,tterm_id, URL

// Case 1: target term referenced in our vocab
if ((is_numeric(@$_GET["tvocab_id"]))) {
    $metadata["arraydata"]["tterm_uri"] = vars2tterm_uri($_GET["tvocab_id"], $_GET["term_id"]);
} elseif (is_numeric(@$_GET["tterm_id"])) {
    $metadata["arraydata"] = ARRAYtargetTerm($_GET["tema"], $_GET["tterm_id"]);
} else {
    $metadata=do_meta_tag();
}

?>
<!DOCTYPE html>
<html lang="<?php echo LANG;?>">
    <head>
        <?php echo HTMLheader($metadata);?>
        <?php echo '<script src="'.T3_WEBPATH.'bootstrap/js/bootstrap.bundle.min.js"></script>';?>
    </head>
    <body>
        <?php if (is_array($metadata["arraydata"])) { 
            echo HTMLmodalTerm($metadata);
        }
        ?>
    </body>
</html>
<?php

// modal body for simple Term data
function HTMLmodalTerm($arrayTermData)
{
    $HTMLactions='';
    $canViewRelations = in_array(
        evalUserLevel($_SESSION[$_SESSION["CFGURL"]]),
        array(1, 2),
        true
    );

    // is foreing term
    if (isset($arrayTermData["arraydata"]["tterm_uri"])) {
        $arrayTterm = ttermFullMetadata(
            $arrayTermData["arraydata"]["tterm_uri"],
            $canViewRelations
        );
        $arrayTermData["arraydata"]["titTema"] = $arrayTterm["tterm"]["string"];
        $arrayTermData["arraydata"]["tema_id"] = $arrayTterm["tterm"]["term_id"];

        if ($canViewRelations) {
            $HTMLtermRelations = HTMLsimpleForeignTerm($arrayTterm, $arrayTterm["URL_ttermData"]);
        }
        $HTMLlinkTerm = '<a href="'.$arrayTterm["URL_ttermData"]["tterm_url"].'" target="_blank" title="'.$arrayTermData["arraydata"]["titTema"].'">'.$arrayTermData["arraydata"]["titTema"].'</a>';
        $HTMLlinkTerm .= ' @ '.$arrayTterm["tvocab"]["tvocab_title"];
    } else {
        if ($canViewRelations) {
            $HTMLtermRelations= HTMLsimpleTerm($arrayTermData);
        }
        $HTMLlinkTerm=HTMLlinkTerm(array("tema_id"=>$arrayTermData["arraydata"]["tema_id"], "tema"=>$arrayTermData["arraydata"]["titTema"]));
        // details and accept links for admin and editor
        if ($canViewRelations) {
            $HTMLactions=HTMLcandidateActions($arrayTermData["arraydata"], '');
        }
    }

    $HTMLtermDetails = '';
    if ($canViewRelations) {
        $HTMLtermDetails = '
                        <div class="te">'.$HTMLtermRelations["BTrows"].'</div>
                        <div class="te">'.$HTMLtermRelations["UFrows"].'</div>
                        <div class="te">'.$HTMLtermRelations["NTrows"].'</div>
                        <div class="te">'.$HTMLtermRelations["RTrows"].'</div>
                        <div class="notas">'.HTMLNotasTermino($arrayTermData["arraydata"]).'</div>';
    }

    $rows='<!-- Modal -->
    <div class="modal fade" id="myModal" tabindex="-1" aria-labelledby="myModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title">'.$HTMLlinkTerm.'</h4>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="'.mb_ucfirst(LABEL_close).'"></button>
                </div>
                <div class="modal-body">
                    '.$HTMLtermDetails.'
                <div class="modal-footer">'.$HTMLactions.'
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">'.mb_ucfirst(LABEL_close).'</button>
                </div>
            </div>
            <!-- /.modal-content -->
        </div>
        <!-- /.modal-dialog -->
    </div>
    <!-- /.modal -->';

    return $rows;

}

?>
