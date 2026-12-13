<?php
// don't load directly
if ((stristr($_SERVER['REQUEST_URI'], "session.php") ) || ( !defined('T3_ABSPATH') )) {
    die("no access");
}
/**
 *      TemaTres : aplicación para la gestión de lenguajes documentales
 *
 *      Copyright (C) 2004-2022 Diego Ferreyra tematres@r020.com.ar
 *      Distribuido bajo Licencia GNU Public License, versión 2 (de junio de 1.991) Free Software Foundation
*/

/**
 * Build search results
 *
 * @param string $texto search string  
 * @param string $tipo  type search  
 * 
 * @return return html content
 */
function resultaBusca($texto, $tipo = "")
{

    global $CFG;

    $texto=XSSprevent(html2txt($texto));
    $resumeResult='';

    //Anulación de sugerencia de términos
    $sgs=array2value("sgs", $_GET) ;

    //Ctrol lenght string
    if ((strlen($texto)>=CFG_MIN_SEARCH_SIZE) || ($tipo=='E')) {
        $sql= ($tipo=='E') ? SQLbuscaExacta("$texto") : SQLbuscaSimple("$texto");
        $sql_cant=SQLcount($sql);
    } else {
        $sql_cant='0' ;
        $resumeResult = '<p class="alert alert-danger" role="alert">'.sprintf(MSG_minCharSerarch, stripslashes($texto), strlen($texto), CFG_MIN_SEARCH_SIZE-1).'</p>' ;
    }

    $body='<div id="bodyText"><h2>'.LABEL_busqueda.'</h2>' ;

    $body.=$resumeResult;

    if ($sql_cant==0) {
        $body.= '<p class="alert alert-danger" role="alert"><strong>0</strong> '.MSG_ResultBusca.' <strong> "<em>'.stripslashes($texto).'</em>"</strong></p>' ;
    }

    if ($sql_cant>0) {
        $ibusca = 0 ;
        $acumula_indice='';
        $acumula_temas='';
        $row_result='<div class="tab-pane fade show active" id="results">' ;

        $row_result.= '<p class="alert alert-info" role="alert"><strong>'.$sql_cant.'</strong> '.MSG_ResultBusca.' <strong> "<em>'.stripslashes($texto).'</em>"</strong></p>' ;
        $row_result.='<ul>' ;

        while ($resulta_busca=$sql->FetchRow()) {
            $ibusca=++$ibusca;
            $acumula_indice.=$resulta_busca["indice"];

            $acumula_temas.=$resulta_busca["id_definitivo"].'|' ;

            if ($ibusca=='1') {
                //Guardar el primer término para ver si hay coincidencia exacta
                $primerTermino=$resulta_busca["tema"];
                $primerTermino_id=($resulta_busca["id_definitivo"]) ? $resulta_busca["id_definitivo"] : $resulta_busca["tema_id"];
            }

            //si hubo coicidencia exacta y están apagadas las sugerencias
            if ((strtoupperUTF8($primerTermino)==trim(strtoupperUTF8($texto))) && (($sgs=='off') || ($sql_cant==1))) {
                return HTMLbodyTermino(ARRAYverDatosTermino($primerTermino_id));
            }

            $leyendaTerminoLibre=(@$resulta_busca["esTerminoLibre"]=='SI') ? ' ('.LABEL_terminoLibre.')' : '' ;

            $styleClassLink= (intval($resulta_busca["estado_id"])!==13) ? 'estado_termino'.$resulta_busca["estado_id"] : '' ;
            $styleClassLinkMetaTerm= ($resulta_busca["isMetaTerm"]=='1') ? 'metaTerm' : '' ;

            //Si no es un término preferido
            if ($resulta_busca["termino_preferido"]) {
                switch ($resulta_busca["t_relacion"]) {
                    case '4'://UF
                        $leyendaConector=USE_termino;
                        break;

                    case '5'://Tipo relacion término equivalente parcialmente
                        $leyendaConector='<abbr title="'.LABEL_termino_parcial_equivalente.'" lang="'.LANG.'">'.EQP_acronimo.'</abbr>' ;
                        break;

                    case '6'://Tipo relacion término equivalente
                        $leyendaConector='<abbr title="'.LABEL_termino_equivalente.'" lang="'.LANG.'">'.EQ_acronimo.'</abbr>' ;
                        break;

                    case '7'://Tipo relacion término no equivalente
                        $leyendaConector='<abbr title="'.LABEL_termino_no_equivalente.'" lang="'.LANG.'">'.NEQ_acronimo.'</abbr>' ;
                        break;

                    case '8'://Tipo relacion término equivalente inexacta
                        $leyendaConector='<abbr title="'.LABEL_termino_parcial_equivalente.'" lang="'.LANG.'">'.EQP_acronimo.'</abbr>' ;
                        break;
                }


                if ((in_array($resulta_busca["rr_code"], $CFG["HIDDEN_EQ"])) && (evalUserLevel($_SESSION[$_SESSION["CFGURL"]])==0)) {
                    $row_result.= '<li><a class="'.$styleClassLink.' '.$styleClassLinkMetaTerm.'" title="'.LABEL_verDetalle.$resulta_busca["tema"].'" href="'.URL_BASE.'index.php?tema='.$resulta_busca["id_definitivo"].'">'.$resulta_busca["termino_preferido"].'</a></li>' ;
                } else {
                    $row_result.= '<li><em><a class="'.$styleClassLink.' '.$styleClassLinkMetaTerm.'" title="'.LABEL_verDetalle.$resulta_busca["tema"].'" href="'.URL_BASE.'index.php?tema='.$resulta_busca["tema_id"].'">'.$resulta_busca["tema"].'</a></em> '.$leyendaConector.' <a title="'.LABEL_verDetalle.$resulta_busca["tema"].'" href="'.URL_BASE.'index.php?tema='.$resulta_busca["id_definitivo"].'">'.$resulta_busca["termino_preferido"].'</a> </li>';
                }
            } else {// es un término preferido
                $row_result.='<li><a class="'.$styleClassLink.' '.$styleClassLinkMetaTerm.'"  title="'.LABEL_verDetalle.$resulta_busca["tema"].'" href="'.URL_BASE.'index.php?tema='.$resulta_busca["id_definitivo"].'">'.$resulta_busca["tema"].'</a> '.$leyendaTerminoLibre.'</li>';
            }
        };//fin del while
        $row_result.='</ul>' ;
        $row_result.='</div>' ; //fin de div de búsqueda

        //Si no hubo coincidencia exacta
        if ((strtoupperUTF8($primerTermino)!==trim(strtoupperUTF8($texto))) && (array2value("sgs",$_GET)!='off')) {
            $body.=HTMLsugerirTermino($texto, $acumula_temas);
        }

        $result_suplementaTG=HTMLbusquedaExpandidaTG($acumula_indice, $acumula_temas, $texto);
        $result_suplementaTR=HTMLbusquedaExpandidaTR($acumula_temas, $texto);



        if ($result_suplementaTG["count"]>0) {
            $row_resultTGmenu='<li class="nav-item"><a class="nav-link" href="#suplementaTG" data-bs-toggle="tab">'.mb_ucfirst(LABEL_resultados_suplementarios).' ('.$result_suplementaTG["count"].')</a></li>' ;
            $row_resultTG='<div class="tab-pane fade" id="suplementaTG">'.$result_suplementaTG["html"].'</div>' ;
        } else {
            $row_resultTG='';
            $row_resultTGmenu='';

        }

        if ($result_suplementaTR["count"]>0) {
            $row_resultTRmenu='<li class="nav-item"><a class="nav-link" href="#suplementaTR" data-bs-toggle="tab">'.mb_ucfirst(LABEL_resultados_relacionados).' ('.$result_suplementaTR["count"].')</a></li>' ;
            $row_resultTR='<div class="tab-pane fade" id="suplementaTR">'.$result_suplementaTR["html"].'</div>' ;
        } else{
            $row_resultTR='';
            $row_resultTRmenu='';
        }


        $body.='<div id="listaBusca">' ;

        $body.='<ul id="myTermTab" class="nav nav-tabs nav-fill flex-nowrap mb-3" role="tablist">
		<li class="nav-item"><a class="nav-link active" href="#results" data-bs-toggle="tab">'.mb_ucfirst(LABEL_results).' ('.$sql_cant.') </a></li>' ;
        $body.=$row_resultTGmenu.$row_resultTRmenu;
        $body.='</ul>' ;

        // Tabs content
        $body.='<div id="tabContent" class="tab-content">' ;

        $body.=$row_result.$row_resultTG.$row_resultTR;


        $body.='</div>' ;//fin de fiv de tabs
    } elseif (strlen($texto)>=CFG_MIN_SEARCH_SIZE) {// Si no hay resultados y la expresión es mayor al mínimo
    //sugerir o mostrar que no hay resultados
        $body.=HTMLsugerirTermino($texto);
    };// fin de if result

    $body.='    </div>' ; //container;
    $body.='</div>' ; 
    return $body;
};


//

//
// ARMADOR DE HTML CON DATOS DEL TERMINO
//
function doContextoTermino($idTema, $i_profundidad)
{

    global $CFG;

    //recibe de HTMLbodyTermino
    //$idTema = id del término
    //$i_profundidad= contador de profundidad

        $int=$itg=$iuf=$iuse=$irt=$ieq=0;
        
        $row_NT=$row_TG=$row_UP=$row_TR=$row_EQ=$row_USE='';

    //Terminos específicos
    $sqlNT=SQLverTerminosE($idTema);

    //Se devolverá el tema_id para utilizar en fuentes XML y como tema_id canónico
    $tema_id=$idTema;

    while ($datosNT=$sqlNT->FetchRow()) {
        $int=++$int;

        if ($datosNT["id_te"]) {
            $link_next=' <a href="javascript:expand(\''.$datosNT["id_tema"].'\')" title="'.LABEL_verDetalle.' '.$datosNT["tema"].'"><span id="expandTE'.$datosNT["id_tema"].'">&#x25ba;</span><span id="contraeTE'.$datosNT["id_tema"].'" style="display: none">&#x25bc;</span></a>' ;
            $link_next.=HTMLverTE($datosNT["id_tema"], $i_profundidad);
        } else {
            $link_next='' ;
        };

        // abre lista TE
        $row_NT.='<li  id="t'.$datosNT["id_tema"].'">' ;

        //editor de relaciones
        if (in_array(evalUserLevel($_SESSION[$_SESSION["CFGURL"]]),array(1,2))) {
            $td_delete='<a type="button" class="btn btn-danger btn-xs" id="elimina_'.$datosNT["id_tema"].'" title="'.LABEL_borraRelacion.'"  class="eliminar" href="'.URL_BASE.'index.php?ridelete='.$datosNT["id_relacion"].'&amp;tema='.$idTema.'" onclick="return askData();">'.HTMLicon('remove').'</a> ' ;
            $row_NT.=' '.$td_delete.'<abbr class="thesacronym" title="'.TE_termino.' '.$datosNT["rr_value"].'" lang="'.LANG.'" id="r'.$datosNT["rel_id"].'"><span class="editable_selectTE" id="edit_rel_id'.$datosNT["rel_id"].'" style="display: inline">'.TE_acronimo.$datosNT["rr_code"].'</span>'.$i_profundidad.'</abbr> ' ;

            //Editor de código
            $row_NT.=($CFG["_USE_CODE"]=='1') ? '<div title="term code, click to edit" class="editable_textarea" id="code_tema'.$datosNT["id_tema"].'">'.$datosNT["code"].'</div>' : '' ;
        } else {
            $row_NT.=' <abbr class="thesacronym'.HTMLclassHiddenAcronym().'" id="r'.$datosNT["rel_id"].'" title="'.TE_termino.' '.$datosNT["rr_value"].'" lang="'.LANG.'">'.TE_acronimo.$datosNT["rr_code"].$i_profundidad.'</abbr> ' ;
            //ver  código
            $row_NT.=($CFG["_SHOW_CODE"]=='1') ? ' '.$datosNT["code"].' ' : '' ;
        }

        $css_class_MT=($datosNT["isMetaTerm"]==1) ? ' class="metaTerm" ' : '' ;
        $label_MT=($datosNT["isMetaTerm"]==1) ? NOTE_isMetaTerm : '' ;

        $row_NT.=$CFG["REL_SYMBOLS"]["NT"].' <a '.$css_class_MT.' title="'.LABEL_verDetalle.' '.$datosNT["tema"].' ('.TE_termino.') '.$label_MT.'"  href="'.URL_BASE.'index.php?tema='.$datosNT["id_tema"].'&amp;/'.string2url($datosNT["tema"]).'" id="nt'.$datosNT["id_tema"].'">'.$datosNT["tema"].'</a> '.HTMLcopyClick('nt'.$datosNT["id_tema"], array("isMetaTerm"=>$datosNT["isMetaTerm"],"isValidTerm"=>1,"copy_click"=>(($CFG["COPY_CLICK"]==1) ? 1 : 0))).$link_next.'</li>' ;
    };

    // Terminos TG, UF y TR
    $sqlTotalRelacionados=SQLverTerminoRelaciones($tema_id);

    while ($datosTotalRelacionados= $sqlTotalRelacionados->FetchRow()) {
        if (in_array(evalUserLevel($_SESSION[$_SESSION["CFGURL"]]),array(1,2))) {
            $td_delete='<a type="button" class="btn btn-danger btn-xs" title="'.LABEL_borraRelacion.'" href="'.URL_BASE.'index.php?ridelete='.$datosTotalRelacionados["id_relacion"].'&amp;tema='.$idTema.'" onclick="return askData();">'.HTMLicon('remove').'</a> ' ;
            $classAcrnoyn='editable_select'.$datosTotalRelacionados["t_relacion"];
        } else {
            $td_delete='' ;
            $classAcrnoyn='thesacronym'.HTMLclassHiddenAcronym() ;
        };

        // Change to metaTerm attributes
        if (($datosTotalRelacionados["BT_isMetaTerm"]==1)) {
            $css_class_MT= ' class="metaTerm" ' ;
            $label_MT=NOTE_isMetaTerm;
        } else {
            $css_class_MT= '' ;
            $label_MT='' ;
        }

 
        switch ($datosTotalRelacionados["t_relacion"]) {

            case '3':// TG
                $itg=++$itg;
                $row_TG.='          <li>' ;
                //$row_TG.=HTMLcopyClick('bt'.$datosTotalRelacionados["tema_id"],array("isMetaTerm"=>$datosTotalRelacionados["BT_isMetaTerm"],"isValidTerm"=>1,"copy_click"=>$CFG["COPY_CLICK"]));
                $row_TG.=' '.$td_delete.'<abbr class="'.$classAcrnoyn.'" id="edit_rel_id'.$datosTotalRelacionados["rel_id"].'" style="display: inline" title="'.TG_termino.' '.$datosTotalRelacionados["rr_value"].'" lang="'.LANG.'">'.TG_acronimo.$datosTotalRelacionados["rr_code"].'</abbr>' ;
                        

                $row_TG.=$CFG["REL_SYMBOLS"]["BT"].' <a '.$css_class_MT.' title="'.LABEL_verDetalle.' '.$datosTotalRelacionados["tema"].' ('.TG_termino.') '.$label_MT.'"  href="'.URL_BASE.'index.php?tema='.$datosTotalRelacionados["tema_id"].'&amp;/'.string2url($datosTotalRelacionados["tema"]).'" id="bt'.$datosTotalRelacionados["tema_id"].'">'.$datosTotalRelacionados["tema"].'</a> '.HTMLcopyClick('bt'.$datosTotalRelacionados["tema_id"], array("isMetaTerm"=>$datosTotalRelacionados["BT_isMetaTerm"],"isValidTerm"=>1,"copy_click"=>(($CFG["COPY_CLICK"]==1) ? 1 : 0))).'</li>' ;
                break;

            case '4':// UF
                //hide hidden equivalent terms
                if ((!in_array($datosTotalRelacionados["rr_code"], $CFG["HIDDEN_EQ"])) || (evalUserLevel($_SESSION[$_SESSION["CFGURL"]])>0)) {
                    $iuf=++$iuf;
                    $row_UP.='          <li>'.$td_delete.'<abbr class="'.$classAcrnoyn.'" id="edit_rel_id'.$datosTotalRelacionados["rel_id"].'" style="display: inline" title="'.UP_termino.' '.$datosTotalRelacionados["rr_value"].'" lang="'.LANG.'">'.UP_acronimo.$datosTotalRelacionados["rr_code"].'</abbr>' ;
                    $row_UP.=$CFG["REL_SYMBOLS"]["UF"].' <a class="NoTerm" title="'.LABEL_verDetalle.' '.$datosTotalRelacionados["tema"].' ('.UP_termino.')"  href="'.URL_BASE.'index.php?tema='.$datosTotalRelacionados["tema_id"].'&amp;/'.string2url($datosTotalRelacionados["tema"]).'">'.$datosTotalRelacionados["tema"].'</a></li>' ;
                }
                break;

            case '2':// TR
                $irt=++$irt;
                $row_TR.='<li>' ;
                //$row_TR.=HTMLcopyClick('rt'.$datosTotalRelacionados["tema_id"],array("isMetaTerm"=>$datosTotalRelacionados["isMetaTerm"],"isValidTerm"=>1,"copy_click"=>$CFG["COPY_CLICK"]));
            
                $row_TR.=' '.$td_delete.'<abbr class="'.$classAcrnoyn.'" id="edit_rel_id'.$datosTotalRelacionados["rel_id"].'" style="display: inline" title="'.TR_termino.' '.$datosTotalRelacionados["rr_value"].'" lang="'.LANG.'">'.TR_acronimo.$datosTotalRelacionados["rr_code"].'</abbr>' ;


                $row_TR.=$CFG["REL_SYMBOLS"]["RT"].' <a '.$css_class_MT.' title="'.LABEL_verDetalle.' '.$datosTotalRelacionados["tema"].' ('.TR_termino.') '.$label_MT.'"  href="'.URL_BASE.'index.php?tema='.$datosTotalRelacionados["tema_id"].'&amp;/'.string2url($datosTotalRelacionados["tema"]).'" id="rt'.$datosTotalRelacionados["tema_id"].'">'.$datosTotalRelacionados["tema"].'</a> '.HTMLcopyClick('rt'.$datosTotalRelacionados["tema_id"], array("isMetaTerm"=>$datosTotalRelacionados["isMetaTerm"],"isValidTerm"=>1,"copy_click"=>(($CFG["COPY_CLICK"]==1) ? 1 : 0))).'</li>' ;
                break;

            case '5':// parcialmente EQ
                $ieq=++$ieq;
                $row_EQ.='          <li>'.$td_delete.' <abbr class="thesacronym" title="'.LABEL_termino_parcial_equivalente.'" lang="'.LANG.'">'.EQP_acronimo.'</abbr> ' ;
                $row_EQ.='          <a title="'.LABEL_verDetalle.' '.$datosTotalRelacionados["tema"].' ('.LABEL_termino_parcial_equivalente.')"  href="'.URL_BASE.'index.php?tema='.$datosTotalRelacionados["tema_id"].'&amp;/'.string2url($datosTotalRelacionados["tema"]).'">'.$datosTotalRelacionados["tema"].'</a> ('.$datosTotalRelacionados["titulo"].')</li>' ;
                break;

            case '6':// EQ
                $ieq=++$ieq;
                $row_EQ.='          <li>'.$td_delete.' <abbr class="thesacronym" title="'.LABEL_termino_equivalente.'" lang="'.LANG.'">'.EQ_acronimo.'</abbr> ' ;
                $row_EQ.='          <a title="'.LABEL_verDetalle.' '.$datosTotalRelacionados["tema"].' ('.LABEL_termino_equivalente.')"  href="'.URL_BASE.'index.php?tema='.$datosTotalRelacionados["tema_id"].'&amp;/'.string2url($datosTotalRelacionados["tema"]).'">'.$datosTotalRelacionados["tema"].'</a> ('.$datosTotalRelacionados["titulo"].')</li>' ;
                break;

            case '7':// NO EQ
                $ieq=++$ieq;
                $row_EQ.='          <li>'.$td_delete.' <abbr class="thesacronym" title="'.LABEL_termino_no_equivalente.'" lang="'.LANG.'">'.NEQ_acronimo.'</abbr> ' ;
                $row_EQ.='          <a title="'.LABEL_verDetalle.' '.$datosTotalRelacionados["tema"].' ('.LABEL_termino_no_equivalente.')"  href="'.URL_BASE.'index.php?tema='.$datosTotalRelacionados["tema_id"].'&amp;/'.string2url($datosTotalRelacionados["tema"]).'">'.$datosTotalRelacionados["tema"].'</a> ('.$datosTotalRelacionados["titulo"].')</li>' ;
                break;
        }
    };

    //Si no es un término válido y es un UF.
    if (SQLcount($sqlTotalRelacionados)==0) {
        $sqlTerminosValidosUF=SQLterminosValidosUF($idTema);

        while ($arrayTerminosValidosUF= $sqlTerminosValidosUF->FetchRow()) {
            //Reasignación del tema_id para utilizar en fuentes XML y como tema_id canónico
            $tema_id=$arrayTerminosValidosUF["tema_pref_id"];

            switch ($arrayTerminosValidosUF["t_relacion"]) {
                case '4':// USE
                    $leyendaConector=USE_termino;
                    $iuse=++$iuse;
                    $row_USE.='<li><em>'.$arrayTerminosValidosUF["tema"].'</em> '.$leyendaConector.' <a title="'.LABEL_verDetalle.$arrayTerminosValidosUF["tema_pref"].'" href="'.URL_BASE.'index.php?tema='.$arrayTerminosValidosUF["tema_pref_id"].'">'.$arrayTerminosValidosUF["tema_pref"].'</a> </li>'."\r\n" ;
                    break;


                case '5':// parcialmente EQ
                    $leyendaConector='<abbr class="thesacronym" title="'.LABEL_termino_parcial_equivalente.'" lang="'.LANG.'">'.EQP_acronimo.'</abbr>' ;
                    $ieq=++$ieq;
                    $row_EQ='<li><em>'.$arrayTerminosValidosUF["tema"].'</em> ('.$arrayTerminosValidosUF["titulo"].' / '.$arrayTerminosValidosUF["idioma"].') '.$leyendaConector.' <a title="'.LABEL_verDetalle.$arrayTerminosValidosUF["tema_pref"].'" href="'.URL_BASE.'index.php?tema='.$arrayTerminosValidosUF["tema_pref_id"].'">'.$arrayTerminosValidosUF["tema_pref"].'</a> </li>'."\r\n" ;
                    break;

                case '6':// EQ
                    $leyendaConector='<abbr class="thesacronym" title="'.LABEL_termino_equivalente.'" lang="'.LANG.'">'.EQ_acronimo.'</abbr>' ;
                    $ieq=++$ieq;
                    $row_EQ='<li><em>'.$arrayTerminosValidosUF["tema"].'</em> ('.$arrayTerminosValidosUF["titulo"].' / '.$arrayTerminosValidosUF["idioma"].') '.$leyendaConector.' <a title="'.LABEL_verDetalle.$arrayTerminosValidosUF["tema_pref"].'" href="'.URL_BASE.'index.php?tema='.$arrayTerminosValidosUF["tema_pref_id"].'">'.$arrayTerminosValidosUF["tema_pref"].'</a> </li>'."\r\n" ;
                    break;

                case '7':// NO EQ
                    $leyendaConector='<abbr class="thesacronym" title="'.LABEL_termino_no_equivalente.'" lang="'.LANG.'">'.NEQ_acronimo.'</abbr>' ;
                    $ieq=++$ieq;
                    $row_EQ='<li><em>'.$arrayTerminosValidosUF["tema"].'</em> ('.$arrayTerminosValidosUF["titulo"].' / '.$arrayTerminosValidosUF["idioma"].') '.$leyendaConector.' <a title="'.LABEL_verDetalle.$arrayTerminosValidosUF["tema_pref"].'" href="'.URL_BASE.'index.php?tema='.$arrayTerminosValidosUF["tema_pref_id"].'">'.$arrayTerminosValidosUF["tema_pref"].'</a> </li>'."\r\n" ;
                    break;
            }
        };
    }

    $rows=array("UP"=>doListaTag($iuf, 'ul', $row_UP, "UP", "list-unstyled"),
    "USE"=>doListaTag($iuse, 'ul', $row_USE, "EQ", "list-unstyled"),
    "TR"=>doListaTag($irt, 'ul', $row_TR, "TR", "list-unstyled"),
    "TG"=>doListaTag($itg, 'ul', $row_TG, "TG", "list-unstyled"),
    "TE"=>doListaTag($int, 'ul', $row_NT, "TE", "list-unstyled"),
    "EQ"=>doListaTag($ieq, 'ul', $row_EQ, "EQ", "list-unstyled")
    );

    $cant_relaciones=array(
    "cantUF"=>$iuf,
    "cantRT"=>$irt,
    "cantTG"=>$itg,
    "cantNT"=>$int,
    "cantEQ"=>$ieq,
    "cantTotal"=>$iuf+$irt+$itg+$int+$iuse+$ieq
    );

    return array("HTMLterminos"=>$rows,
    "cantRelaciones"=>$cant_relaciones,
    "tema_id"=>$tema_id);
};
//



function HTMLmenuCustumRel($tema_id, $arrayDataRelation)
{

    $arrayLabel[2]=array(TR_acronimo,TR_termino);
    $arrayLabel[3]=array(TG_acronimo,TG_termino);
    $arrayLabel[4]=array(UP_acronimo,UP_termino);

    if (evalUserLevel($_SESSION[$_SESSION["CFGURL"]])>0) {
        $rows.='<abbr class="editable_select'.$arrayDataRelation[t_relacion].'" id="edit_rel_id'.$arrayDataRelation["rel_id"].'" style="display: inline" title="'.$arrayLabel["$arrayDataRelation[t_relacion]"][1].' '.$arrayDataRelation["rr_value"].'" lang="'.LANG.'">'.$arrayLabel["$arrayDataRelation[t_relacion]"][0].$arrayDataRelation["rr_code"].'</abbr>' ;
    } else {
        $rows.='<abbr class="editable_select'.$arrayDataRelation[t_relacion].'" id="r'.$arrayDataRelation["rel_id"].'" style="display: inline" title="'.$arrayLabel["$arrayDataRelation[t_relacion]"][1].' '.$arrayDataRelation["rr_value"].'" lang="'.LANG.'">'.$arrayLabel["$arrayDataRelation[t_relacion]"][0].$arrayDataRelation["rr_code"].'</abbr>' ;
    }

    return $rows;
}




/** home page for term */
function HTMLbodyTermino($array)
{

    global $MSG_ERROR_RELACION, $CFG;

    $user_level=evalUserLevel($_SESSION[$_SESSION["CFGURL"]]);

    $editFlag=evalUser4Term($_SESSION[$_SESSION["CFGURL"]],$array);

    $sqlMiga=SQLarbolTema($array["idTema"]);

    $cantBT=SQLcount($sqlMiga);

    $i_profundidad=($cantBT>0) ? $cantBT : 1;

    $HTMLterminos=doContextoTermino($array["idTema"], $i_profundidad);

    $fecha_crea=do_fecha($array["cuando"]);
    $fecha_estado=do_fecha($array["cuando_estado"]);

    $menu_miga='';
    //Si tiene padres
    if ($cantBT>0) {
        while ($arrayMiga=$sqlMiga->FetchRow()) {
            if ($arrayMiga["tema_id"]!==$array["idTema"]) {
                $menu_miga.='<li class="breadcrumb-item"><a title="'.LABEL_verDetalle.$arrayMiga["tema"].'" href="'.URL_BASE.'index.php?tema='.$arrayMiga["tema_id"].'&amp;/'.string2url($arrayMiga["tema"]).'" >'.$arrayMiga["tema"].'</a></li>' ;
            }
        }
    };

    $row_miga='<nav aria-label="Ruta de navegación" id="breadScrumb"><ol class="breadcrumb flex-wrap"><li class="breadcrumb-item"><a title="'.MENU_Inicio.'" href="'.URL_BASE.'index.php">'.mb_ucfirst(MENU_Inicio).'</a></li>'.$menu_miga.'<li class="breadcrumb-item">'.$array["titTema"].'</li></ol></nav>' ;

    $body='<div id="bodyText">' ;

    //MENSAJE DE ERROR
    $body.=$MSG_ERROR_RELACION;


    $badge_status=($array["estado_id"]==13) ? '' : '<span class="badge rounded-pill text-bg-warning">'.mb_ucfirst(arrayReplace(array(12,14),array(LABEL_Candidato,LABEL_Rechazado),$array["estado_id"])).'</span>'; 
    // accept button for a candidate, for admin and editor, under the same conditions as the Options menu
    $accept_button='';
    if (in_array($user_level, array('1','2')) && ($array["estado_id"]=='12') && ($HTMLterminos["cantRelaciones"]["cantTotal"]=='0')) {
        $accept_button=' <a class="btn btn-primary btn-sm" href="'.URL_BASE.'index.php?tema='.$array["idTema"].'&amp;estado_id=13" onclick="return confirm('.htmlspecialchars(json_encode(mb_ucfirst(LABEL_AceptarTermino).'?'), ENT_QUOTES).')">'.mb_ucfirst(LABEL_AceptarTermino).'</a>';
    }
    if ($array["isMetaTerm"]==1) {
        $body.=' <h1 class="metaTerm estado_termino'.$array["estado_id"].'" title="'.$array["titTema"].' - '.NOTE_isMetaTermNote.'" id="T'.$array["tema_id"].'">'.$array["titTema"].' </h1>'.$accept_button ;
        $body.=' <p class="metaTerm alert" title="'.NOTE_isMetaTermNote.'" id="noteT'.$array["tema_id"].'">'.NOTE_isMetaTerm.'</p>' ;
    } else {
        $body.=' <h1 class="estado_termino'.$array["estado_id"].'">'.$array["titTema"].' '.$badge_status.$accept_button.' </h1>' ;
    }
    //div oculto para eliminar término
    if ($editFlag==1) {
        $body.=HTMLconfirmDeleteTerm($array);
    }

    // Div miga de pan
    $body.='<div id="breadScrumb">' ;
    $body.=$row_miga;
    $body.='</div>' ;
    // fin Div miga de pan

    $body.='<ul id="myTermTab" class="nav nav-tabs nav-fill flex-nowrap mb-3" role="tablist"><li class="nav-item" role="presentation">   <button class="nav-link active" id="tab-term" data-bs-toggle="tab" data-bs-target="#theTerm" type="button" role="tab" aria-controls="theTerm" aria-selected="true">'.mb_ucfirst(LABEL_Termino).'</button></li>' ;

    $body.=($array["isMetaTerm"]!=1) ? '<li class="nav-item" role="presentation"><button class="nav-link" id="tab-meta" data-bs-toggle="tab" data-bs-target="#globalSearchTerm" type="button" role="tab" aria-controls="globalSearchTerm" aria-selected="false">'.mb_ucfirst(LABEL_busqueda).'</button></li>' : '' ;
    $body.='<li class="nav-item" role="presentation"><button class="nav-link" id="tab-meta" data-bs-toggle="tab"
            data-bs-target="#metadataTerm" type="button" role="tab" aria-controls="metadataTerm" aria-selected="false">'.mb_ucfirst(LABEL_metadatos).'</button></li>' ;
    $body.='</ul>' ;


    /* select Term menu editor */
    switch ($user_level) {
         case '1':
             // admin
            $body.=HTMLtermMenuBT5($array, $HTMLterminos["cantRelaciones"]);
             break;
         case '2':
             // editor
            $body.=HTMLtermMenuBT5($array, $HTMLterminos["cantRelaciones"]);
             break;
         case '3':
             // colab.
            $body.= ($editFlag==1) ? HTMLtermMenuBT54Colab($array, $HTMLterminos["cantRelaciones"]) : '';
             break;
         
         default:
             // code...
             break;
     }     

    // Tabs content
    $body.='<div id="tabContent" class="tab-content">' ;

    // Div relaciones del terminos
    $body.='<div class="tab-pane fade show active" id="theTerm">' ;


    $copy_link=HTMLcopyClick('strterm', array("isMetaTerm"=>$array["isMetaTerm"],"isValidTerm"=>boolval(isValidTerm($array["tema_id"])),"copy_click"=>$CFG["COPY_CLICK"]));

    //el termino //span editable
    if ((evalUserLevel($_SESSION[$_SESSION["CFGURL"]])>0) && ($editFlag==1)) {
        $body.='<dfn class="term"id="term">'.$copy_link.'<span id="edit_tema'.$array["tema_id"].'" class="edit_area_term">'.$array["titTema"].'</span></dfn> ' ;
    } else {
        $body.='<dfn><span id="strterm">'.$array["titTema"].'</span>'.$copy_link.'</dfn>' ;
    }

    $body.=HTMLNotasTermino($array, $editFlag);

    $body.=HTMLshowCode($array,$editFlag);

    // "+" next to the relation headings for admin and editor, under the same conditions as the Add and Options menus
    $add_links=array("UF"=>'',"BT"=>'',"NT"=>'',"RT"=>'');
    if (in_array($user_level, array('1','2')) && ($array["estado_id"]=='13') && (isValidTerm($array["tema_id"]))) {
        $add_links["UF"]=HTMLlinkAddRelation('addUF', MENU_AgregarUP, $array["idTema"]);
        if (($HTMLterminos["cantRelaciones"]["cantTG"]==0) || ($_SESSION["CFGPolijerarquia"]=='1')) {
            $add_links["BT"]=HTMLlinkAddRelation('addBT', MENU_AgregarTG, $array["idTema"]);
        }
        $add_links["NT"]=HTMLlinkAddRelation('addNT', MENU_AgregarTE, $array["idTema"]);
        $add_links["RT"]=HTMLlinkAddRelation('addRTnw', MENU_AgregarTR, $array["idTema"]);
    }

    if ($HTMLterminos["cantRelaciones"]["cantUF"]>0) {
        $body.='<h4>'.mb_ucfirst(LABEL_nonPreferedTerms).$add_links["UF"].'</h4>' ;
        $body.='<div>'.$HTMLterminos["HTMLterminos"]["UP"].'</div>' ;
    }
    if ($HTMLterminos["cantRelaciones"]["cantTG"]>0) {
        $body.='<h4>'.mb_ucfirst(LABEL_broatherTerms).$add_links["BT"].'</h4>' ;
        $body.='<div>'.$HTMLterminos["HTMLterminos"]["TG"].'</div>' ;
    }
    //display terms relations
    $body.=$HTMLterminos["HTMLterminos"]["USE"];

    /* 
    * if (($HTMLterminos["cantRelaciones"]["cantNT"]>0) || ($add_links["NT"])) {
    * Only show addlinks if there are relations    
    */
    if ($HTMLterminos["cantRelaciones"]["cantNT"]>0) {
        $body.='<h4>'.mb_ucfirst(LABEL_narrowerTerms).$add_links["NT"].'</h4>' ;
        $body.='<div>'.$HTMLterminos["HTMLterminos"]["TE"].'</div>' ;
    }

    if ($HTMLterminos["cantRelaciones"]["cantRT"]>0) {
        $body.='<h4>'.mb_ucfirst(LABEL_relatedTerms).$add_links["RT"].'</h4>' ;
        $body.='<div>'.$HTMLterminos["HTMLterminos"]["TR"].'</div>' ;
    }


    if ($HTMLterminos["cantRelaciones"]["cantEQ"]>0) {
        $body.=$HTMLterminos["HTMLterminos"]["EQ"];
    }

    $body.=HTMLtargetTerms($array["tema_id"]);

    $body.=HTMLURI4term($array["tema_id"]);
    // fin Div relaciones del terminos
    $body.='    </div>' ;



    // Div búsuqeda
    $body.=($array["isMetaTerm"]!=1) ? '<div class="tab-pane fade" id="globalSearchTerm">'.HTML_URLsearch($CFG["SEARCH_URL_SITES"], $array).'</div>' : '';

    // Div metadata
    $body.='<div class="tab-pane fade" id="metadataTerm">' ;
    $body.=HTMLtermMetadata($array, $HTMLterminos["cantRelaciones"]);
    $body.='</div>' ;




    $body.='</div>' ;// Tabs content

    //i_profundidad
    $middle_deep=SQLcount(SQLTermDeep($array["tema_id"]));

    if ($i_profundidad==1) {
        $body.=HTMLcloudTerms($middle_deep, 10, $array["tema_id"]);
    }


    $body.='</div>' ;    // Fin div bodyText

    return $body;
};



function HTMLmainMenu()
{
    $evalUserLevel=evalUserLevel($_SESSION[$_SESSION["CFGURL"]]);

    $row='<li class="nav-item dropdown"><a href="#" id="dropdownMenu2" class="nav-link dropdown-toggle" role="button" data-bs-toggle="dropdown" aria-expanded="false">'.mb_ucfirst(LABEL_Menu).' </a>' ;

    $row.='<ul class="dropdown-menu">' ;
    /**
    * Admin menu
     */
    if ($evalUserLevel==1) {
        $row.='<li class="dropdown-submenu"><a href="#" class="dropdown-item">'.LABEL_Admin.'</a>' ;
        $row.='<ul class="dropdown-menu">' ;
        $row.='<li><a class="dropdown-item" title="'.mb_ucfirst(LABEL_lcConfig).'" href="admin.php?vocabulario_id=list">'.mb_ucfirst(LABEL_lcConfig).'</a></li>' ;
        $row.='<li><a class="dropdown-item" title="'.mb_ucfirst(MENU_bulkEdition).'" href="admin.php?doAdmin=bulkReplace">'.mb_ucfirst(MENU_bulkEdition).'</a></li>' ;
        $row.='<li><a class="dropdown-item" title="'.mb_ucfirst(MENU_glossConfig).'" href="admin.php?doAdmin=glossConfig">'.mb_ucfirst(MENU_glossConfig).'</a></li>' ;
        $row.='<li><a class="dropdown-item" title="'.mb_ucfirst(MENU_Usuarios).'" href="admin.php?user_id=list">'.mb_ucfirst(MENU_Usuarios).'</a></li>' ;
        $row.='<li><a class="dropdown-item" title="'.mb_ucfirst(LABEL_import).'" href="admin.php?doAdmin=import" >'.mb_ucfirst(LABEL_import).'</a></li>' ;
        $row.='<li><a class="dropdown-item" title="'.mb_ucfirst(LABEL_export).'" href="admin.php?doAdmin=export">'.mb_ucfirst(LABEL_export).'</a></li>' ;

        $row.='<li class="dropdown-submenu"><a href="#" class="dropdown-item">'.mb_ucfirst(LABEL_dbMantenimiento).'</a>
		<ul class="dropdown-menu">' ;
        $row.='<li><a class="dropdown-item" href="admin.php?doAdmin=reindex">'.mb_ucfirst(LABEL_reIndice).'</a></li>' ;

        //Enable or not SPARQL endpoint
        $row.=(CFG_ENABLE_SPARQL==1) ? '<li><a class="dropdown-item" href="admin.php?doAdmin=updateEndpoint">'.mb_ucfirst(LABEL_updateEndpoint).'</a></li>' :'' ;

        $row.='<li><a class="dropdown-item" href="admin.php?doAdmin=massiverem" title="'.mb_ucfirst(MENU_massiverem).'">'.mb_ucfirst(MENU_massiverem).'</a></li>' ;
        $row.='<li><a class="dropdown-item" title="'.mb_ucfirst(MENU_DatosTesauro).'" href="admin.php?opTbl=TRUE">'.mb_ucfirst(LABEL_OptimizarTablas).'</a></li>' ;
        $row.='<li><a class="dropdown-item" title="'.mb_ucfirst(LABEL_update2_2x3_2).'" href="admin.php?doAdmin=updte2_2x3_2">'.mb_ucfirst(LABEL_update2_2x3_2).'</a></li>' ;
        $row.='<li><a class="dropdown-item" title="'.mb_ucfirst(LABEL_update1_6x1_7).'" href="admin.php?doAdmin=updte1_6x1_7">'.mb_ucfirst(LABEL_update1_6x1_7).'</a></li>' ;
        $row.='</ul></li>' ;

        $row.='</ul></li>' ;
    }

    /**
    Menu ver
     */
    $row.='<li class="dropdown-submenu"><a href="#" class="dropdown-item">'.mb_ucfirst(LABEL_Ver).'</a><ul class="dropdown-menu">' ;

    $row.='<li><a class="dropdown-item" title="'.mb_ucfirst(LABEL_terminosLibres).'" href="'.URL_BASE.'index.php?verT=L">'.mb_ucfirst(LABEL_terminosLibres).'</a></li>' ;
    $row.='<li><a class="dropdown-item" title="'.mb_ucfirst(LABEL_terminosRepetidos).'" href="'.URL_BASE.'index.php?verT=R">'.mb_ucfirst(LABEL_terminosRepetidos).'</a></li>' ;
    $row.='<li><a class="dropdown-item" title="'.mb_ucfirst(LABEL_termsNoBT).'" href="'.URL_BASE.'index.php?verT=NBT">'.mb_ucfirst(LABEL_termsNoBT).'</a></li>' ;
    $row.='<li><a class="dropdown-item" title="'.mb_ucfirst(LABEL_Rechazados).'" href="'.URL_BASE.'index.php?estado_id=14">'.mb_ucfirst(LABEL_Rechazados).'</a></li>' ;
    $row.='<li><a class="dropdown-item" title="'.mb_ucfirst(LABEL_Candidato).'" href="'.URL_BASE.'index.php?estado_id=12">'.mb_ucfirst(LABEL_Candidatos).'</a></li>' ;
    $row.='</ul></li>' ;


    //User menu
    if ($evalUserLevel!==3) $row.='<li><a class="dropdown-item" title="'.LABEL_bulkTranslate.'" href="'.URL_BASE.'index.php?mod=trad">'.mb_ucfirst(MENU_bulkTranslate).'</a></li>' ;
    $row.='<li><a class="dropdown-item" title="'.LABEL_FORM_simpleReport.'" href="'.URL_BASE.'index.php?mod=csv">'.LABEL_FORM_simpleReport.'</a></li>' ;
    $row.='<li><a class="dropdown-item" title="'.MENU_MisDatos.'" href="login.php">'.MENU_MisDatos.'</a></li>' ;
    $row.='<li><a class="dropdown-item" title="'.MENU_Salir.'" href="'.URL_BASE.'index.php?cmdlog='.substr(md5(date("Ymd")), "5", "10").'">'.MENU_Salir.'</a></li>' ;

    $row.='   </ul>' ;
    $row.='</li>' ;

    if ($evalUserLevel==3){
        $row.='<li class="nav-item"><a class="nav-link" role="button" title="'.mb_ucfirst(MENU_AgregarT).'" href="index.php?taskterm=addTerm&amp;tema=0">'.mb_ucfirst(MENU_AgregarT).'</a></li>' ;
    }else{
        $row.='<li class="nav-item dropdown"><a href="#" id="dropdownMenu3" class="nav-link dropdown-toggle" role="button" data-bs-toggle="dropdown" aria-expanded="false">'.mb_ucfirst(MENU_AgregarT).' </a>' ;

        $row.='<ul class="dropdown-menu">' ;
        $row.='<li><a class="dropdown-item" role="button" title="'.mb_ucfirst(MENU_AgregarT).'" href="index.php?taskterm=addTerm&amp;tema=0">'.mb_ucfirst(MENU_AgregarT).'</a></li>' ;
        $row.='<li><a class="dropdown-item" role="button" href="index.php?taskterm=addTermSuggested" title="'.mb_ucfirst(LABEL__getForRecomendation).'">'.mb_ucfirst(LABEL__getForRecomendation).'</a></li>' ;
        $row.='<li><a class="dropdown-item" role="button" href="index.php?taskterm=getWikidataTerm" title="'.mb_ucfirst(LABEL__getForWikidataTerms).'">'.mb_ucfirst(LABEL__getForWikidataTerms).'</a></li>' ;
        $row.='<li><hr class="dropdown-divider"></li>' ;        
        $row.='<li><a class="dropdown-item" role="button" href="index.php?taskterm=findTermNews" title="'.mb_ucfirst(LABEL__getForTargetVocabularyNews).'">'.mb_ucfirst(LABEL__getForTargetVocabularyNews).'</a></li>' ;
        $row.='  </ul>' ;
        $row.='</li>' ;
    }

    return $row;
};




/*** Nota Ficha del término * */
function HTMLNotasTermino($array, $editFlag = 0)
{

    if (!is_array($array["notas"])) {
        return;
    }


    $body_note=array();

    for ($iNota=0; $iNota<(count($array["notas"])); ++$iNota) {
        $tipoNota=(in_array($array["notas"][$iNota]["tipoNota_id"], array(8,9,10,11,15))) ? arrayReplace(array(8,9,10,11,15), array(LABEL_NA,LABEL_NH,LABEL_NB,LABEL_NP,LABEL_NC), $array["notas"][$iNota]["tipoNota_id"]) : $array["notas"][$iNota]["tipoNotaLabel"];
        //idioma de la nota
        //Rellenar si esta vacion
        $array["notas"][$iNota]["lang_nota"]=(!$array["notas"][$iNota]["lang_nota"]) ? $_SESSION["CFGIdioma"] : $array["notas"][$iNota]["lang_nota"];

        //no mostrar si es igual al idioma del vocabulario
        $label_lang_nota=($array["notas"][$iNota]["lang_nota"]==$_SESSION["CFGIdioma"]) ? '' : ' ('.$array["notas"][$iNota]["lang_nota"].')' ;

        /**reorganize the note array to create type note groups  */
        @$body_note[$tipoNota]["content"].='<div class="card-body" id="note_id'.$array["notas"][$iNota]["id"].'">'.sanitizeNoteHTML(wiki2link($array["notas"][$iNota]["nota"])).HTMLsource4note($array["notas"][$iNota]["id"]).'</div>' ;

        if ($editFlag==1) {
            $body_note[$tipoNota]["content"].='<div class="card-footer"">' ;
            $body_note[$tipoNota]["content"].=' '.$array["notas"][$iNota]["cuando_nota"].' <a class="right_separator" href="'.URL_BASE.'sobre.php?user_id='.$array["notas"][$iNota]["user_id"].'#termaudit" title="'.LABEL_DatosUser.'">'.$array["notas"][$iNota]["user"].'</a>' ;
            $body_note[$tipoNota]["content"].=' <span class="right_separator"><a role="button" class="btn btn-primary btn-xs" href="'.URL_BASE.'index.php?editNota='.$array["notas"][$iNota]["id"].'&amp;taskterm=editNote&amp;tema='.$array["idTema"].'">'.mb_ucfirst(LABEL_EditarNota).'</a>' ;
            $body_note[$tipoNota]["content"].=' <a role="button" class="btn btn-danger btn-xs" href="'.URL_BASE.'index.php?tema='.$array["idTema"].'&amp;idTema='.$array["idTema"].'&amp;idNota='.$array["notas"][$iNota]["id"].'&amp;taskNota=rem" name="eliminarNota" title="'.LABEL_EliminarNota.'" onclick="return confirm('.htmlspecialchars(json_encode(mb_ucfirst(LABEL_EliminarNota).'?'), ENT_QUOTES).')"/>'.mb_ucfirst(LABEL_EliminarNota).'</a></span>' ;

            $body_note[$tipoNota]["content"].='</div>' ;
        }

        @$body_note[$tipoNota]["cant"]=++$body_note[$tipoNota]["cant"];
        @$body_note[$tipoNota]["note_type"]=$array["notas"][$iNota]["tipoNota"];
    };// fin del for
    
    if (count($body_note)>0) {
        $i=0;
        $body='<div class="panel-group" id="notas_collap">' ;
        foreach ($body_note as $note_type => $note) {
            $i=++$i;
            $display_note=($note["note_type"]==$_SESSION[$_SESSION["CFGURL"]]["_GLOSS_NOTES"]) ? ' show' : '' ;
            $body.='<div class="card">
				    <div class="card-header">
				      <h5 class="card-title"><a class="accordion-toggle" data-bs-toggle="collapse" href="#collapseNote'.$i.'">'.$note_type.'</a>' ;
        
            // for add copy button in notes: ' .HTMLcopyClick('collapseNote'.$i, array("isMetaTerm"=>0,"isValidTerm"=>1,"copy_click"=>1) ). '
            if ($note["cant"]>1) {
                $body.=' <span class="badge rounded-pill text-bg-secondary">'.$note["cant"].'</span>' ;
            }
            $body.='</h5></div>
				    <div id="collapseNote'.$i.'" class="justify-text collapse'.$display_note.'">'.$note["content"].' </div>
				  </div>' ;
        }
        $body.='</div>' ;
    }else{
        $body='';
    }
    return $body;
};




/** BUCLE HACIA ARRIBA */
function sql_rel($idTema, $i)
{
    if ($i<10) {// Para evitar bucle infinito en caso de error por relaciones recursivas. max= 10
        $sql=SQLbucleArriba($idTema);
        if (SQLcount($sql)=='0') {
            $datos=ARRAYverTerminoBasico($idTema);
            if ($i==0) {
                $enlace.='#'.$datos[titTema].' ' ;
            } else {
                $enlace.='#<a title="'.LABEL_verDetalle.$datos[titTema].'" href="'.URL_BASE.'index.php?tema='.$datos[idTema].'">'.$datos[titTema].'</a>' ;
            };

            return $enlace;
        } else {
            return ver_txt($sql, $i);
        };
    };
};



//
// //// PROCESAMIENTO HTML DEL BUCLE HACIA ARRIBA
//

function ver_txt($datos, $i)
{
    while ($lista=$datos->FetchRow()) {
        if ($i==0) {
            $rows.='#'.$lista[2].'' ;
        } else {
            $rows.='#<a title="'.LABEL_verDetalle.$lista[2].'" href="'.URL_BASE.'index.php?tema='.$lista[1].'">'.$lista[2].'</a>' ;
        }

        if ($lista[0]>0) {
            $rows.=sql_rel($lista[0], $i+1);
        }
    };

    return $rows;
};



/** Armado del menú de cambio de idioma  */
function doMenuLang($tema_id = "0")
{

    global $idiomas_disponibles;

    $selectLang='<form id="select-lang" method="get" class="m-0 ms-auto" action="index.php">' ;
    $selectLang.='<select class="form-select form-select w-auto shadow" name="setLang" id="setLang" onchange="this.form.submit();">' ;
    foreach ($idiomas_disponibles as $key => $value) {
        if ($value[2]==$_SESSION[$_SESSION["CFGURL"]]["lang"][2]) {
            $selectLang.='<option value="'.$value[2].'" selected>'.mb_ucfirst($value[0]).'</option>' ;
        } else {
            $selectLang.='<option value="'.$value[2].'">'.mb_ucfirst($value[0]).'</option>' ;
        };
    };

    $selectLang.='</select>' ;

    if ((is_numeric($tema_id)) && ($tema_id>0)) {
        $selectLang.='<input type="hidden" name="tema" value="'.$tema_id.'" />' ;
    }
    $selectLang.='</form>' ;

    return $selectLang;
};





/** Armado de tabla de términos según meses  */
function doBrowseTermsFromDate($month, $year, $ord = "")
{

    global $MONTHS;
    $sql=SQLlistTermsfromDate($month, $year, $ord);
    $rows.='<div class="table-responsive"> ' ;
    $rows.='<table id="termaudit" class="table table-striped table-bordered table-sm table-hover" summary="'.LABEL_auditoria.'" >' ;
    $rows.='<tbody>' ;
    while ($array=$sql->FetchRow()) {
        $fecha_termino=do_fecha($array["cuando"]);

        $rows.='<tr>' ;
        $rows.='<td class="izq">'.HTMLlinkTerm($array, array("modal"=>1)).'</td>' ;
        $rows.='<td>'.$fecha_termino["dia"].' / '.$fecha_termino["descMes"].' / '.$fecha_termino["ano"].'</td>' ;
        if (evalUserLevel($_SESSION[$_SESSION["CFGURL"]])==0) {
            $rows.='<td><a href="admin.php?user_id='.$array["id_usuario"].'" title="'.LABEL_DatosUser.'">'.$array["apellido"].', '.$array["nombres"].'</a></td>' ;
        } else {
            $rows.='<td>'.$array["apellido"].', '.$array["nombres"].'</td>' ;
        }
        $rows.='</tr>' ;
    };
    $rows.='</tbody>' ;

    $rows.='<thead>' ;
    $rows.='<tr>' ;
    $rows.='<th class="izq" colspan="3"><a href="'.URL_BASE.'sobre.php#termaudit" title="'.mb_ucfirst(LABEL_auditoria).'">'.mb_ucfirst(LABEL_auditoria).'.</a> &middot; '.$fecha_termino["descMes"].' / '.$fecha_termino["ano"].': '.SQLcount($sql).' '.LABEL_Terminos.'</th>' ;
    $rows.='</tr>' ;

    $rows.='<tr>' ;
    $rows.='<th><a href="'.URL_BASE.'sobre.php?m='.$month.'&y='.$year.'&ord=T#termaudit" title="'.LABEL_ordenar.' '.LABEL_Termino.'">'.mb_ucfirst(LABEL_Termino).'</a></th>' ;
    $rows.='<th><a href="'.URL_BASE.'sobre.php?m='.$month.'&y='.$year.'&ord=F#termaudit" title="'.LABEL_ordenar.' '.LABEL_Fecha.'">'.mb_ucfirst(LABEL_Fecha).'</a></th>' ;
    $rows.='<th><a href="'.URL_BASE.'sobre.php?m='.$month.'&y='.$year.'&ord=U#termaudit" title="'.LABEL_ordenar.' '.MENU_Usuarios.'">'.mb_ucfirst(MENU_Usuarios).'</a></th>' ;
    $rows.='</tr>' ;
    $rows.='</thead>' ;


    $rows.='<tfoot>' ;
    $rows.='<tr>' ;
    $rows.='<td class="izq">'.mb_ucfirst(LABEL_TotalTerminos).'</td>' ;
    $rows.='<td colspan="2">'.SQLcount($sql).'</td>' ;
    $rows.='</tr>' ;
    $rows.='</tfoot>' ;

    $rows.='</table>        ' ;
    $rows.='</div>        ' ;
    return $rows;
};



/** Armado de browse de términos  */
function doBrowseTermsByDate()
{
    global $MONTHS;
    $sql=SQLtermsByDate();
    $TotalTerminos=0;

    $rows='<div class="table-responsive"> ' ;
    $rows.='<table id="termaudit" class="table table-striped table-bordered table-sm table-hover" summary="'.mb_ucfirst(LABEL_auditoria).'">' ;
    $rows.='<thead>' ;

    $rows.='<tr>' ;
    $rows.='<th colspan="3" class="titulo_tabla">'.mb_ucfirst(LABEL_auditoria).'</th>' ;
    $rows.='</tr>' ;

    $rows.='<tr>' ;
    $rows.='<th>'.mb_ucfirst(LABEL_ano).'</th>' ;
    $rows.='<th>'.mb_ucfirst(LABEL_mes).'</th>' ;
    $rows.='<th>'.mb_ucfirst(LABEL_Terminos).'</th>' ;
    $rows.='</tr>' ;
    $rows.='</thead>' ;


    $rows.='<tbody>' ;
    while ($array=$sql->FetchRow()) {
        $fecha_termino=do_fecha($array["cuando"]);
        $rows.='<tr>' ;
        $rows.='<td class="centrado">'.$array["years"].'</td>' ;
        $rows.='<td class="centrado"><a href="'.URL_BASE.'sobre.php?m='.$array["months"].'&y='.$array["years"].'#termaudit" title="'.LABEL_verDetalle.$fecha_termino["descMes"].'">'.$fecha_termino["descMes"].'</a></td>' ;
        $rows.='<td class="centrado">'.$array["cant"].'</td>' ;
        $rows.='</tr>' ;
        $TotalTerminos+=$array["cant"];
    };
    $rows.='</tbody>' ;
    $rows.='<tfoot>' ;
    $rows.='<tr>' ;
    $rows.='<td colspan="2">'.mb_ucfirst(LABEL_TotalTerminos).'</td>' ;
    $rows.='<td>'.$TotalTerminos.'</td>' ;
    $rows.='</tr>' ;
    $rows.='</tfoot>' ;

    $rows.='</table>        ' ;
    $rows.='</div>        ' ;
    return $rows;
};



function HTML_URLsearch($display = array(), $arrayTema = array())
{

    global $CFG;
    $ARRAY_busquedas=$CFG["SEARCH_URL_SITES_SINTAX"];

    $string_busqueda = $arrayTema["titTema"];
    $html = '  <div class="d-flex flex-wrap align-items-baseline gap-2 mb-3"><h4 class="mb-0">'.mb_ucfirst(LABEL_Buscar).' <em>'.$string_busqueda.'</em></h4></div>';
    $html .= '<div class="row g-2" id="external-search">';
    
    foreach ($display as $sitename) {
        if (in_array($sitename, $ARRAY_busquedas)) {
            continue;
        }
        $site = $ARRAY_busquedas[$sitename];
        $url = $site['url'];
        if ($site['encode']=='utf8') {
            $url = str_replace('STRING_BUSQUEDA', urlencode(utf8_encode($string_busqueda)), $url);
        } else {
            $url = str_replace('STRING_BUSQUEDA', $string_busqueda, $url);
        }

        $html .='<div class="col-12 col-sm-6 col-lg-4">
      <a class="card h-100 external-search-card"
         href="'.$url.'" target="_blank" title="'.LABEL_Buscar.' '.$arrayTema["titTema"].'  ('.$site["leyenda"].')" rel="noopener noreferrer">
        <div class="card-body d-flex align-items-center gap-2 py-2">
          <img src="'.T3_WEBPATH.'/images/'.$site["favicon"].'" width="20" height="20"
               alt="" loading="lazy" decoding="async">
          <span class="fw-semibold">'.$site["leyenda"].'</span>
        </div>
      </a>
    </div>';

    }
    $html .= '</div>';

    return $html;
};



/** Expande una busqueda hacia arriba == busca los términos más generales de los términos especificos devueltos en una busqueda  */
function HTMLbusquedaExpandidaTG($acumula_indice, $acumula_temas, $string)
{

    global $DBCFG;

    $array_indice = explode("|", $acumula_indice);
    $array_temas = explode("|", $acumula_temas);

    $cantValores=array_count_values($array_indice);
    $array_indice=array_unique($array_indice);

    $row_result='';
    $recordCount=0;

    foreach ($array_indice as $key => $val) {
        if (!in_array($val, $array_temas)) {
            $temas_ids.=$val.',' ;
        }
    }

    //Si no hay términos más genericos que los resultados
    if (@$temas_ids) {
        $sql=SQLlistaTema_id(substr($temas_ids, 0, -1));

        $recordCount=SQLcount($sql);



        //Si hay resultados
        if ($recordCount>0) {
            $row_result= '<p class="alert alert-info" role="alert"><strong>'.$recordCount.'</strong> '.LABEL_resultados_suplementarios.': <strong> "<em>'.stripslashes($string).'</em>"</strong></p>' ;
            $row_result.='<ul >' ;
            while ($resulta_busca=$sql->FetchRow()) {
                $ibusca=++$ibusca;
                $row_result.='<li>'.HTMLlinkTerm($resulta_busca).'</li>' ;
            }
            $row_result.='</ul>' ;
        };
    }

    return array("html"=>$row_result,"count"=>$recordCount);
};




/** Expande una busqueda hacia terminos relacionados == busca los términos relacionados de los términos especificos devueltos en una busqueda  */
function HTMLbusquedaExpandidaTR($acumula_temas, $string)
{

    $temas_ids=str_replace("|", ",", $acumula_temas);
    //Si no hay términos más genericos que los resultados


    $row_result='';
    $recordCount=0;

    if (@$temas_ids) {
        $sql=SQLexpansionTR(substr($temas_ids, 0, -1));
        $recordCount=SQLcount($sql);

        //Si hay resultados
        if ($recordCount>0) {
            $row_result.= '<p class="alert alert-info" role="alert"><strong>'.$recordCount.'</strong> '.LABEL_resultados_relacionados.': <strong> "<em>'.stripslashes($string).'</em>"</strong></p>' ;
            $row_result.='<ul >' ;

            while ($resulta_busca=$sql->FetchRow()) {
                $ibusca=++$ibusca;
                $row_result.='<li>'.HTMLlinkTerm($resulta_busca).'</li>' ;
            }
            $row_result.='</ul>' ;
        }
    }
    return array("html"=>$row_result,"count"=>$recordCount);
};


/**  mostrar html de términos específicos  */
function HTMLverTE($tema_id, $i_profundidad, $i = "")
{

    global $CFG;
    $sql=SQLverTerminosE($tema_id);
    $rows='<ul id="masTE'.$tema_id.'"  style="list-style:none; display: none">' ;
    //Contador de profundidad de TE desde la raíz
    $i_profundidad=($i_profundidad==0) ? 1 : $i_profundidad;
    $i_profundidad=++$i_profundidad;

    //Contador de profundidad de TE desde el TE base
    $i=++$i;
    while ($array=$sql->FetchRow()) {
        if ($array["id_te"]) {
            if ($i<CFG_MAX_TREE_DEEP) {
                $link_next='  <a href="javascript:expand(\''.$array["id_tema"].'\')" title="'.LABEL_verDetalle.' '.$array["tema"].' ('.TE_termino.')" ><span id ="expandTE'.$array["id_tema"].'">&#x25ba;</span><span id ="contraeTE'.$array["id_tema"].'" style="display: none">&#x25bc;</span></a> ' ;
                $link_next.=HTMLverTE($array["id_tema"], $i_profundidad, $i);
            } else {
                $link_next='&nbsp; <a title="'.LABEL_verDetalle.TE_termino.' '.$array["tema"].'" href="'.URL_BASE.'index.php?tema='.$array["id_tema"].'">&#x25ba;</a>' ;
                //$link_next=JHTMLverTE($tema_id);
            }
        } else {
            $link_next='' ;
        };

        $css_class_MT=($array["isMetaTerm"]==1) ? ' class="metaTerm" ' : '' ;

        $label_MT=($array["isMetaTerm"]==1) ? NOTE_isMetaTerm : '' ;

        $rows.='<li class="listTE">' ;
        $rows.=' <abbr class="thesacronym'.HTMLclassHiddenAcronym().'" title="'.TE_termino.'" lang="'.LANG.'">'.TE_acronimo.$i_profundidad.'</abbr> ' ;
        $rows.=HTMLshowCode($array);
        $rows.=$CFG["REL_SYMBOLS"]["NT"].' <a id="nt'.$array["id_tema"].'" '.$css_class_MT.' title="'.LABEL_verDetalle.' '.$array["tema"].' ('.TE_termino.') '.$label_MT.'"  href="'.URL_BASE.'index.php?tema='.$array["id_tema"].'&amp;/'.string2url($array["tema"]).'">'.$array["tema"].'</a> '.HTMLcopyClick('nt'.$array["id_tema"], array("isMetaTerm"=>$array["isMetaTerm"],"isValidTerm"=>1,"copy_click"=>(($CFG["COPY_CLICK"]==1) ? 1 : 0))).$link_next.'</li>' ;
    };
    $rows.='</ul>' ;

    return $rows;
}


function JHTMLverTE($tema_id)
{
    global $CFG;
    return '<div id="treeTerm" data-url="suggest.php?node='.$tema_id.'"></div>' ;
}


/** términos según estados  */
function HTMLlistaTerminosEstado($estado_id, $limite = "")
{

    //Estados posibles y aceptados
    $arrayEstados_id=array(12,14);

    //Descripcion de estados
    $arrayEstados=array("12"=>LABEL_Candidatos,"13"=>LABEL_Aceptados,"14"=>LABEL_Rechazados);

    if (in_array($estado_id, $arrayEstados_id)) {
        $sql=SQLterminosEstado($estado_id, $limite);

        // details and accept links for admin and editor
        $isEditor=in_array(evalUserLevel($_SESSION[$_SESSION["CFGURL"]]), array('1','2'));

        $rows.='<div><h3>'.mb_ucfirst($arrayEstados[$estado_id]).' ('.SQLcount($sql).') </h3>' ;

        if (SQLcount($sql)>0) {
            $rows.='<div class="table-responsive"> ' ;
            $rows.='<table id="termaudit" class="table table-striped table-bordered table-sm table-hover">
			<thead>
			<tr>
				<th>'.mb_ucfirst(LABEL_Termino).'</th>
				<th>'.mb_ucfirst(LABEL_Fecha).'</th>'.(($isEditor) ? '
				<th>'.mb_ucfirst(LABEL_Opciones).'</th>' : '').'
			</tr>
			</thead>
			<tbody>' ;

            while ($array = $sql->FetchRow()) {
                $styleTerm='estado_termino'.$array["estado_id"];

                $css_class_MT=($array["isMetaTerm"]==1) ? ' class="metaTerm" ' : '' ;
                $rows.= '<tr data-tema="'.$array["tema_id"].'">' ;
                $rows.=  '     	<td>'.HTMLlinkTerm($array, array("style"=>$styleTerm,"modal"=>1)).'</td>' ;
                $rows.=  '      <td>'.$array["cuando"].'</td>' ;
                if ($isEditor) {
                    $rows.=  '      <td>'.HTMLcandidateActions($array).'</td>' ;
                }
                $rows.=  ' </tr>' ;
            };
            $rows.='        </tbody>		</table>' ;
            $rows.='        </div>' ;
        }
    }//if in_array

    $rows.='</div>' ;

    return $rows;
};


/* Links to the term page and, for a candidate without relations (as in the Options menu), to accept it without reloading
the page (js.php); used in the candidate list and the quick view (modal.php), for admin and editor */
function HTMLcandidateActions($array, $class = 'btn-sm')
{
    $rows='<a class="btn btn-outline-secondary '.$class.'" href="'.URL_BASE.'index.php?tema='.$array["tema_id"].'">'.mb_ucfirst(LABEL_Detalle).'</a>';
    if (($array["estado_id"]=='12') && (SQLcount(SQLcheckFreeTerm($array["tema_id"]))=='1')) {
        $rows.=' <a class="btn btn-primary '.$class.' acceptTerm" data-tema="'.$array["tema_id"].'" data-confirm="'.mb_ucfirst(LABEL_AceptarTermino).'?" data-accepted="'.mb_ucfirst(LABEL_Aceptado).'" href="'.URL_BASE.'index.php?tema='.$array["tema_id"].'&amp;estado_id=13">'.mb_ucfirst(LABEL_AceptarTermino).'</a>';
    }
    return $rows;
}

function HTMLlistaTerminosFecha($limite = "")
{

    //Descripcion de estados
    $arrayEstados=array("12"=>LABEL_Candidatos,"13"=>LABEL_Aceptados,"14"=>LABEL_Rechazados);


    $sql=SQLlastTerms($limite);

    $rows='<div><h3>'.mb_ucfirst(LABEL_newsTerm).'</h3>' ;

    if (SQLcount($sql)>0) {
        $rows.='<div class="table-responsive"> ' ;
        $rows.='<table id="termaudit" class="table table-striped table-bordered table-sm table-hover">
			<thead>
			<tr>
				<th>'.mb_ucfirst(LABEL_Termino).'</th>
				<th>'.mb_ucfirst(LABEL_lastChangeDate).'</th>
			</tr>
			</thead>
			<tbody>' ;

        while ($array = $sql->FetchRow()) {
            $css_class_MT=($array["isMetaTerm"]==1) ? ' class="metaTerm" ' : '' ;
            $styleTerm='estado_termino'.$array["estado_id"];

            $fecha=(@$array["cuando_final"]) ? $array["cuando_final"] : $array["cuando"];
            $rows.= '<tr>' ;
            $rows.=  '     	<td>'.HTMLlinkTerm($array, array("style"=>$styleTerm,"modal"=>1)).'</td>' ;
            $rows.=  '      <td>'.$fecha.'</td>' ;
            $rows.=  ' </tr>' ;
        };
        $rows.='        </tbody>		</table>' ;
        $rows.='        </div>' ;
    }

    $rows.='</div>' ;

    return $rows;
};



/** HTML de Acaso quiso decir... (levenstein)  */
function HTMLsugerirTermino($texto, $acumula_temas = "0")
{

    $sqlSimilar=SQLsimiliar($texto, $acumula_temas);

    if (SQLcount($sqlSimilar)>0) {
        while ($arraySimilar=$sqlSimilar->FetchRow()) {
            $listaCandidatos.= $arraySimilar["tema"].'|' ;
        }

        $listaCandidatos=explode("|", $listaCandidatos);
        $similar = new Qi_Util_Similar($listaCandidatos, $texto);
        $sugerencia= $similar->sugestao();

        $evalSimilar=evalSimiliarResults($texto, $sugerencia);

        if ($sugerencia && ($evalSimilar)) {
            $rows.='<h4>'.mb_ucfirst(LABEL_TERMINO_SUGERIDO).' <em><strong><a href="'.URL_BASE.'index.php?'.FORM_LABEL_buscar.'='.$sugerencia.'&amp;sgs=off" title="'.LABEL_verDetalle.$sugerencia.'">'.$sugerencia.'</a></strong></em> </h4>' ;
        }
    } else {
        return;
    }
    return $rows;
}


/**
Display top terms
 */
function HTMLtopTerms($letra = "")
{

    global $CFG;

    $_TOP_TERMS_BROWSER=(in_array($CFG["_TOP_TERMS_BROWSER"], array(1,0))) ? $CFG["_TOP_TERMS_BROWSER"] : 0;

    $rows='<div class="clearer-top"></div>' ;
    if ($_TOP_TERMS_BROWSER==1) {
        //Top terms
        $sql=SQLverTopTerm();

        while ($array = $sql->FetchRow()) {
            $rows.='<h2 class="TThtml">' ;
            $rows.=HTMLshowCode($array);
            $rows.=HTMLlinkTerm($array);
            $rows.='  <a href="javascript:expand(\''.$array["id"].'\')" title="'.LABEL_verDetalle.' '.$array["tema"].' ('.TE_termino.')" ><span id ="expandTE'.$array["id"].'">&#x25ba;</span><span id ="contraeTE'.$array["id"].'" style="display: none">&#x25bc;</span></a> ' ;
            $rows.='</h2>' ;
            $rows.=HTMLverTE($array["id"], 1, 0);
        };
    } else {
        $rows.='<div id="treeTerm" data-url="suggest.php?node=TT"></div>' ;
    }

    return $rows;
}


function HTMLlistaAlfabeticaUnica($letra = "")
{

    $menuNoAlfabetico='' ;
    $menuAlfabetico='' ;

    $sqlMenuAlfabetico=SQLlistaABC($letra);
    if (SQLcount($sqlMenuAlfabetico)>0) {
        $rows='<ul class="pagination pagination-sm justify-content-center flex-wrap m-0">' ;
        while ($datosAlfabetico = $sqlMenuAlfabetico->FetchRow()) {
            $datosAlfabetico[0]=isValidLetter($datosAlfabetico[0]);

            //is a valid letter
            if (strlen($datosAlfabetico[0])>0) {
                $class = ($datosAlfabetico[1]==0)  ? '' : 'active' ;

                if (!ctype_digit($datosAlfabetico[0])) {
                    $menuAlfabetico.='<li class="page-item '.$class.'">' ;
                    $menuAlfabetico.='    <a class="page-link" title="'.LABEL_verTerminosLetra.' '.$datosAlfabetico[0].'" href="'.URL_BASE.'index.php?letra='.$datosAlfabetico[0].'">'.$datosAlfabetico[0].'</a>' ;
                    $menuAlfabetico.='</li>' ;
                } else {
                    $menuNoAlfabetico='<li class="page-item '.$class.'">' ;
                    $menuNoAlfabetico.='    <a class="page-link" title="'.LABEL_verTerminosLetra.' '.$datosAlfabetico[0].'" href="'.URL_BASE.'index.php?letra='.$datosAlfabetico[0].'">0-9</a>' ;
                    $menuNoAlfabetico.='</li>' ;
                }
            }
        };//fin del while
    }

    $menuAlfabetico='<div class="text-center mb-4"><ul class="pagination pagination-sm justify-content-center">'.$menuNoAlfabetico.$menuAlfabetico.'</ul></div>' ;
    return $menuAlfabetico;
};


/**
All terms form one char
 */
function HTMLterminosLetra($letra)
{

    $cantLetra=numTerms2Letter($letra);

    $letra_label= (!ctype_digit($letra)) ?  $letra : '0-9' ;

    $terminosLetra='<ol class="breadcrumb">' ;
    $terminosLetra.='<li><a title="'.MENU_Inicio.'" href="'.URL_BASE.'index.php">'.mb_ucfirst(MENU_Inicio).'</a></li>' ;
    $terminosLetra.='<li class="active"><em>'.$letra_label.'</em>: <strong>'.$cantLetra.' </strong>'.LABEL_Terminos.'</li>' ;
    $terminosLetra.='</ol>' ;


    $paginado_letras='' ;
    $pag=array2value("p",$_GET);
    $pag= (is_numeric($pag)) ?  $pag : 1;

    if ($cantLetra>0) {
        if ($cantLetra>CFG_NUM_SHOW_TERMSxSTATUS) {
            $paginado_letras=paginate_links(
                array(
                'type' => 'list',
                'show_all' => (($cantLetra/CFG_NUM_SHOW_TERMSxSTATUS)<15) ? true : false,
                'base' => 'index.php?letra='.$letra.'%_%',
                'format' => '&amp;p=%#%',
                'current' => max(1, $pag),
                'total' => $cantLetra/CFG_NUM_SHOW_TERMSxSTATUS
                )
            );
        };

        $limit=CFG_NUM_SHOW_TERMSxSTATUS;


        $min= ($pag-1)*$limit;

        $sqlDatosLetra=SQLmenuABCpages($letra, array("min"=>$min,"limit"=>$limit));

        $start_ol=($min>0) ? $min+1 :1;

        $terminosLetra.='<div id="listaLetras"><ol start="'.$start_ol.'">' ;

        while ($datosLetra= $sqlDatosLetra->FetchRow()) {
            //Si no es un término preferido
            if ($datosLetra["termino_preferido"]) {
                switch ($datosLetra["t_relacion"]) {
                 //UF
                    case '4':
                        $leyendaConector=USE_termino;
                        break;
                 //Tipo relacion término equivalente parcialmente
                    case '5':
                        $leyendaConector='<abbr title="'.LABEL_termino_parcial_equivalente.'" lang="'.LANG.'">'.EQP_acronimo.'</abbr>' ;
                        break;
                    //Tipo relacion término equivalente
                    case '6':
                        $leyendaConector='<abbr title="'.LABEL_termino_equivalente.'" lang="'.LANG.'">'.EQ_acronimo.'</abbr>' ;
                        break;
                    //Tipo relacion término no equivalente
                    case '7':
                        $leyendaConector='<abbr title="'.LABEL_termino_no_equivalente.'" lang="'.LANG.'">'.NEQ_acronimo.'</abbr>' ;
                        break;
                    //Tipo relacion término equivalente inexacta
                    case '8':
                           $leyendaConector='<abbr title="'.LABEL_termino_parcial_equivalente.'" lang="'.LANG.'">'.EQP_acronimo.'</abbr>' ;
                        break;
                }

                $terminosLetra.='<li><em><a title="'.LABEL_verDetalle.xmlentities($datosLetra["tema"]).'" href="'.URL_BASE.'index.php?tema='.$datosLetra["tema_id"].'&amp;/'.string2url($datosLetra["tema"]).'">'.$datosLetra["tema"].'</a></em> '.$leyendaConector.' <a title="'.LABEL_verDetalle.$datosLetra["tema"].'" href="'.URL_BASE.'index.php?tema='.$datosLetra["id_definitivo"].'&amp;/'.($datosLetra["termino_preferido"]).'">'.$datosLetra["termino_preferido"].'</a></li>' ;
            } else {
                $styleClassLink= ($datosLetra["estado_id"]!=='13') ? 'estado_termino'.$datosLetra["estado_id"] : '' ;
                $styleClassLinkMetaTerm= ($datosLetra["isMetaTerm"]=='1') ? 'metaTerm' : '' ;

                $terminosLetra.='<li><a class="'.$styleClassLink.' '.$styleClassLinkMetaTerm.'"  title="'.LABEL_verDetalle.xmlentities($datosLetra["tema"]).'" href="'.URL_BASE.'index.php?tema='.$datosLetra["id_definitivo"].'&amp;/'.string2url($datosLetra["tema"]).'">'.xmlentities($datosLetra["tema"]).'</a></li>' ;
            }
        };
        $terminosLetra.='   </ol>' ;
        $terminosLetra.='</div>' ;
    };


    $terminosLetra.='<div class="row">'.$paginado_letras.'</div>' ;

    return $terminosLetra;
}




/** Armado de resultados de búsqueda avanzada  */
function HTMLadvancedSearchResult($array)
{

    //Ctrol lenght string
    $array["xstring"]=trim(XSSprevent($array["xstring"]));

    if (strlen(trim($array["xstring"]))>=CFG_MIN_SEARCH_SIZE) {
        $sql= SQLadvancedSearch($array);


        $sql_cant=SQLcount($sql);

        $classMensaje= ($sql_cant>0) ? 'info' : 'danger' ;

        $resumeResult = '<p id="adsearch" class="alert alert-'.$classMensaje.'" role="alert"><strong>'.$sql_cant.'</strong> '.MSG_ResultBusca.' <strong> "<em>'.stripslashes($array["xstring"]).'</em>"</strong></p>' ;
    } else {
        $sql_cant='0' ;
        $resumeResult = '<p id="adsearch" class="error">'.sprintf(MSG_minCharSerarch, stripslashes($array["xstring"]), strlen($array["xstring"]), CFG_MIN_SEARCH_SIZE-1).'</p>' ;
    }

    $body.=$resumeResult;

    if ($sql_cant>0) {
        $row_result.='<div id="listaBusca"><ul class="list-unstyled" >' ;

        while ($resulta_busca=$sql->FetchRow()) {
            $ibusca=++$ibusca;
            $css_class_MT=($resulta_busca["isMetaTerm"]==1) ? ' class="metaTerm" ' : '' ;

            //Si no es un término preferido
            if ($resulta_busca["uf_tema_id"]) {
                switch ($resulta_busca["t_relacion"]) {
                    case '4':                    //UF
                        $leyendaConector=USE_termino;
                        break;

                    case '5'://Tipo relacion término equivalente parcialmente
                        $leyendaConector='<abbr title="'.LABEL_termino_parcial_equivalente.'" lang="'.LANG.'">'.EQP_acronimo.'</abbr>' ;
                        break;

                    case '6'://Tipo relacion término equivalente
                        $leyendaConector='<abbr title="'.LABEL_termino_equivalente.'" lang="'.LANG.'">'.EQ_acronimo.'</abbr>' ;
                        break;

                    case '7'://Tipo relacion término no equivalente
                        $leyendaConector='<abbr title="'.LABEL_termino_no_equivalente.'" lang="'.LANG.'">'.NEQ_acronimo.'</abbr>' ;
                        break;

                    case '8'://Tipo relacion término equivalente inexacta
                        $leyendaConector='<abbr title="'.LABEL_termino_parcial_equivalente.'" lang="'.LANG.'">'.EQP_acronimo.'</abbr>' ;
                        break;
                }

                $row_result.='<li><em><a title="'.LABEL_verDetalle.$resulta_busca["tema"].'" href="'.URL_BASE.'index.php?tema='.$resulta_busca["uf_tema_id"].'&amp;/'.string2url($resulta_busca["uf_tema"]).'">'.$resulta_busca["uf_tema"].'</a></em> '.$leyendaConector.' <a title="'.LABEL_verDetalle.$resulta_busca["tema"].'" href="'.URL_BASE.'index.php?tema='.$resulta_busca["tema_id"].'">'.$resulta_busca["tema"].'</a> </li>'."\r\n" ;
            } else // es un término preferido
            {
                $row_result.='<li>'.HTMLlinkTerm($resulta_busca).'</li>' ;
            }
        };//fin del while
        $row_result.='</ul>' ;
        $row_result.='</div>' ;
    };// fin de if result


    return $body.$row_result;
};


/** Show terms from target vocabularies  */
function HTMLtargetTerms($tema_id)
{
    $sql=SQLtargetTerms($tema_id);

    $_GET["taskEdit"]=array2value("taskEdit", $_GET) ;

    if (SQLcount($sql)>0) {
        $rows='<ul class="list-unstyled">' ;

        while ($array=$sql->FetchRow()) {
            if (in_array(evalUserLevel($_SESSION[$_SESSION["CFGURL"]]),array(1,2))) {
                $delLink= '<a type="button" class="btn btn-danger btn-xs" id="elimina_'.$array["tterm_id"].'" title="'.LABEL_borraRelacion.'"  href="'.URL_BASE.'index.php?tterm_id='.$array["tterm_id"].'&amp;tema='.$tema_id.'&amp;tvocab_id='.$array["tvocab_id"].'&amp;taskrelations=delTgetTerm" onclick="return askData();">'.HTMLicon('remove').'</a> ' ;
                $checkLink= '<a id="actua_'.$array["tterm_id"].'" title="'.LABEL_ShowTargetTermforUpdate.'"  class="btn btn-warning btn-xs" href="'.URL_BASE.'index.php?tterm_id='.$array["tterm_id"].'&amp;tema='.$tema_id.'&amp;tvocab_id='.$array["tvocab_id"].'&amp;tterm_id='.$array["tterm_id"].'&amp;taskEdit=checkDateTermsTargetVocabulary">'.LABEL_ShowTargetTermforUpdate.'</a>' ;

                $ttermManageLink=' '.$delLink.' '.$checkLink.'  ' ;
            }

            $rows.='<li>'.$ttermManageLink.' '.FixEncoding(mb_ucfirst($array["tvocab_label"])).' <a href="modal.php?tema='.$tema_id.'&tterm_id='.$array["tterm_id"].'"  class="modalTrigger" title="'.FixEncoding($array["tterm_string"]).'">'.FixEncoding($array["tterm_string"]).'</a>' ;
            $rows.=(($_GET["taskEdit"]=='checkDateTermsTargetVocabulary') && ($_GET["tterm_id"]==$array["tterm_id"]) && (evalUserLevel($_SESSION[$_SESSION["CFGURL"]])>0)) ? HTMLcheckTargetTerm($array) : '' ;
            $rows.='</li>' ;
        }
        $rows.='</ul>' ;
    } else {
        return;
    }

    return $rows;
}

/**
Show URIs associated to term
 */
function HTMLURI4term($tema_id)
{
    $sql=SQLURIxterm($tema_id);

    if (SQLcount($sql)>0) {
        $rows='<ul class="list-unstyled">' ;

        while ($array=$sql->FetchRow()) {
            if (in_array(evalUserLevel($_SESSION[$_SESSION["CFGURL"]]),array(1,2))) {
                $delLink= '<a type="button" class="btn btn-danger btn-xs" id="elimina_'.$array["uri_id"].'" title="'.LABEL_borraRelacion.'"  href="'.URL_BASE.'index.php?uri_id='.$array["uri_id"].'&amp;tema='.$tema_id.'&amp;taskrelations=delURIterm" onclick="return askData();">'.HTMLicon('remove').'</a> ' ;
            }


            $rows.='<li>'.$delLink.' '.mb_ucfirst($array["uri_value"]).': ' ;

            $url_parts=parse_url($array["uri"]);
            if (in_array($url_parts['scheme'], array('http','https'))) {
                $rows.=' <a href="'.$array["uri"].'" target="_blank" title="'.mb_ucfirst($array["uri_value"]).'">'.$array["uri"].'</a>' ;
            } else {
                $rows.=' '.$array["uri"];
            }
            $rows.='</li>' ;
        }
        $rows.='</ul>' ;
    } else {
        return;
    }

    return $rows;
}


/** check changes in one foreing term  */
function HTMLcheckTargetTerm($array)
{

    $dataSimpleChkUpdateTterm=dataSimpleChkUpdateTterm("tematres", $array["tterm_uri"]);

    if ($dataSimpleChkUpdateTterm->result->term->term_id) {
        $tterm_string=XSSprevent((string) $dataSimpleChkUpdateTterm->result->term->string);
        $tterm_id= (int) $dataSimpleChkUpdateTterm->result->term->term_id;
        $tterm_date=$dataSimpleChkUpdateTterm->result->term->date_mod;
    }

    $last_term_update=($array["cuando_last"]) ? $array["cuando_last"] : $array["cuando"];

    /**
    El término no existe más en el vocabulario de destino
     */
    if ($tterm_id<1) {
        $rows.= '<ul class="errorNoImage list-unstyled">' ;
        $rows.= '<li><strong>'.mb_ucfirst(LABEL_notFound).'</strong></li>' ;
        $rows.= '<li><a href="'.URL_BASE.'index.php?tvocab_id='.$array["tvocab_id"].'&amp;tterm_id='.$array["tterm_id"].'&amp;tema='.$array["tema_id"].'&amp;taskrelations=delTgetTerm" class="eliminar" title="'.mb_ucfirst(LABEL_borraRelacion).'">'.mb_ucfirst(LABEL_borraRelacion).'</a></li>' ;
        $rows.= '</ul>' ;
    } /**
    hay actualizacion del término
     */
    elseif ($tterm_date > $last_term_update) {
        $ARRAYupdateTterm["$array[tterm_uri]"]["string"]=FixEncoding($tterm_string);
        $ARRAYupdateTterm["$array[tterm_uri]"]["date_mod"]=$tterm_date;

        $rows.= '<ul class="warningNoImage list-unstyled">' ;
        $rows.= '<li><strong>'.$tterm_string.'</strong></li>' ;
        $rows.= '<li>'.$tterm_date.'</li>' ;
        $rows.= '<li><a href="'.URL_BASE.'index.php?tvocab_id='.$array["tvocab_id"].'&amp;tterm_id='.$array["tterm_id"].'&amp;tgetTerm_id='.$array["tterm_id"].'&amp;tema='.$array["tema_id"].'&amp;taskrelations=updTgetTerm" class="btn btn-success btn-xs" title="'.mb_ucfirst(LABEL_actualizar).'">'.mb_ucfirst(LABEL_actualizar).'</a></li>' ;
        $rows.= '<li><a href="'.URL_BASE.'index.php?tvocab_id='.$array["tvocab_id"].'&amp;tterm_id='.$array["tterm_id"].'&amp;tema='.$array["tema_id"].'&amp;taskrelations=delTgetTerm" title="'.mb_ucfirst(LABEL_borraRelacion).'" class="btn btn-danger btn-xs">'.mb_ucfirst(LABEL_borraRelacion).'</a></li>' ;
        $rows.= '</ul>' ;
    } else {
        $rows='<span class="successNoImage">'.LABEL_termUpdated.'</span>' ;
    }

    return $rows;
}



/***
 * Retrieve paginated link for archive post pages.
 *
 * Technically, the function can be used to create paginated link list for any
 * area. The 'base' argument is used to reference the url, which will be used to
 * create the paginated links. The 'format' argument is then used for replacing
 * the page number. It is however, most likely and by default, to be used on the
 * archive post pages.
 *
 * The 'type' argument controls format of the returned value. The default is
 * 'plain', which is just a string with the links separated by a newline
 * character. The other possible values are either 'array' or 'list'. The
 * 'array' value will return an array of the paginated link list to offer full
 * control of display. The 'list' value will place all of the paginated links in
 * an unordered HTML list.
 *
 * The 'total' argument is the total amount of pages and is an integer. The
 * 'current' argument is the current page number and is also an integer.
 *
 * An example of the 'base' argument is "http://example.com/all_posts.php%_%"
 * and the '%_%' is required. The '%_%' will be replaced by the contents of in
 * the 'format' argument. An example for the 'format' argument is "?page=%#%"
 * and the '%#%' is also required. The '%#%' will be replaced with the page
 * number.
 *
 * You can include the previous and next links in the list by setting the
 * 'prev_next' argument to true, which it is by default. You can set the
 * previous text, by using the 'prev_text' argument. You can set the next text
 * by setting the 'next_text' argument.
 *
 * If the 'show_all' argument is set to true, then it will show all of the pages
 * instead of a short list of the pages near the current page. By default, the
 * 'show_all' is set to false and controlled by the 'end_size' and 'mid_size'
 * arguments. The 'end_size' argument is how many numbers on either the start
 * and the end list edges, by default is 1. The 'mid_size' argument is how many
 * numbers to either side of current page, but not including current page.
 *
 * It is possible to add query vars to the link by using the 'add_args' argument
 * and see {@link add_query_arg()} for more information.
 *
 * @since 2.1.0
 *
 * @param  string|array $args Optional. Override defaults.
 * @return array|string String of page links or array of page links.
 * http://codex.wordpress.org/Function_Reference/paginate_links
  */
function paginate_links($args = '')
{
    $defaults = array(
    'base' => '%_%', // http://example.com/all_posts.php%_% : %_% is replaced by format (below)
    'format' => '?letra=%#%', // ?page=%#% : %#% is replaced by the page number
    'total' => 1,
    'current' => 0,
    'show_all' => false,
    'prev_next' => true,
    'prev_text' => ('&laquo; '.mb_ucfirst(LABEL_Prev)),
    'next_text' => (mb_ucfirst(LABEL_Next).' &raquo;'),
    'end_size' => 1,
    'mid_size' => 2,
    'type' => 'plain',
    'add_args' => false, // array of query args to add
    'add_fragment' => ''
    );

    $args = t3_parse_args($args, $defaults);
    extract($args, EXTR_SKIP);

    // Who knows what else people pass in $args
    $total = (int) $total;
    if ($total < 1) {
        return ;
    }
    $current  = (int) $current;
    $end_size = 0  < (int) $end_size ? (int) $end_size : 1; // Out of bounds?  Make it the default.
    $mid_size = 0 <= (int) $mid_size ? (int) $mid_size : 2;
    $r = '' ;
    $page_links = array();
    $n = 0;
    $dots = false;

    if ($prev_next && $current && 1 < $current) :
        $link = str_replace('%_%', 2 == $current ? '' : $format, $base);
        $link = str_replace('%#%', $current - 1, $link);
        $link .= $add_fragment;
        $page_links[] = '<a class="previous-off" href="'.$link.'" title="' . $prev_text . '">' . $prev_text . '</a>' ;
    endif;
    for ($n = 1; $n <= $total+1; $n++) :
        $n_display = $n;
        if ($n == $current) :
            $page_links[] = '<span class="page-numbers active">'.$n_display.'</span>' ;
            $dots = true;
        else :
            if ($show_all || ( $n <= $end_size || ( $current && $n >= $current - $mid_size && $n <= $current + $mid_size ) || $n > $total - $end_size )) :
                $link = str_replace('%_%', 1 == $n ? '' : $format, $base);
                $link = str_replace('%#%', $n, $link);
                $link .= $add_fragment;
                $page_links[] = '<a class="page-numbers" href="'.$link.'" title="'.LABEL_PageNum.' '.$n_display.'">'.$n_display.'</a>' ;
                $dots = true;
            elseif ($dots && !$show_all) :
                $page_links[] = '<span class="page-numbers dots">&hellip;</span>' ;
                $dots = false;
            endif;
        endif;
    endfor;

    if ($prev_next && $current && ( $current <= $total || -1 == $total )) :
        $link = str_replace('%_%', $format, $base);
        $link = str_replace('%#%', $current + 1, $link);
        $link .= $add_fragment;
        $page_links[] = '<a class="next-off" href="'.$link.'" title="' . $next_text . '">' . $next_text . '</a>' ;
    endif;
    switch ($type) :
        case 'array':
            return $page_links;
                break;
        case 'list':
            $r .= "<ul class='pagination pagination-sm'>\n\t<li>";
            $r .= join("</li>\n\t<li>", $page_links);
            $r .= "</li>\n</ul>\n";
            break;
        default:
            $r = join("\n", $page_links);
            break;
    endswitch;

    return $r;
}

        /***
         * Retorna los datos, acorde al formato de autocompleter
          */
function getData4Autocompleter($searchq, $type = 1)
{
            
    global $CFG;
            
    $sql=($type==1) ? SQLstartWith($searchq) : SQLbuscaTerminosSimple($searchq, "15");

    $arrayResponse=array("query"=>$searchq,"suggestions"=>array());

    while ($array=$sql->FetchRow()) {
        $string_term= (($CFG["_SHOW_CODE"]=='1') && (isset($array["code"]))) ? $array["code"].': '.$array["tema"] : $array["tema"];
        // Terms are stored HTML-encoded (R&amp;D); the JSON carries plain text, which the browser escapes when it displays it
        $arrayResponse["suggestions"][]=array("value"=>html_entity_decode($array["tema"], ENT_QUOTES | ENT_HTML5, 'UTF-8'),"data"=>html_entity_decode($string_term, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    return json_encode($arrayResponse);
};

        /**
        Retorna los datos, acorde al formato de jtree
         */
function getData4jtree($term_id = 0)
{

    global $CFG;
    if (is_numeric($term_id)) {
        // display narrower terms
        $sql=SQLverTerminosE($term_id);
    } elseif ($term_id=='TT') {
        // display top terms
        $sql=SQLverTopTerm();
    } else {
        return;
    }

    $arrayResponse=array();

    while ($array=$sql->FetchRow()) {
        //there are NT?
        $load_on_demand=(@$array["id_te"]==0) ? false : true;

        //is top terms
        $load_on_demand=(@$term_id=='TT') ? true : $load_on_demand;

        if (((evalUserLevel($_SESSION[$_SESSION["CFGURL"]])>0) && ($CFG["_USE_CODE"]=='1')) || ($CFG["_SHOW_CODE"]=='1')) {
            $safeCode = htmlspecialchars(html_entity_decode((string) $array["code"], ENT_QUOTES | ENT_HTML5, "UTF-8"), ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
            $pre_link=' '.$safeCode.' ' ;
        } else {
            $pre_link='	' ;
        }

        $styleClassLink = ($term_id=='TT') ? 'TT' :'' ;

        $link='<span class="TT">'.$pre_link.HTMLlinkTerm($array, array("style"=>$styleClassLink)).'</span>' ;

        array_push(
            $arrayResponse,
            array("label"=>"$link",
            "id"=>$array["tema_id"],
            "load_on_demand"=>$load_on_demand)
        );
    }
    return json_encode($arrayResponse);
};


// display metada about the_term
function HTMLtermMetadata($arrayTerm, $arrayCantRelaciones)
{
    global $CFG;

    $metadataSchemas = array('bs8723','dc','mads','skos','ttl','vdex','xtm','zthes','tbx','json','jsonld');

    $fecha_crea=do_fecha($arrayTerm["cuando"]);
    $fecha_estado=do_fecha($arrayTerm["cuando_estado"]);
    $body='<dl class="dl-horizontal">' ;

    if (evalUserLevel($_SESSION[$_SESSION["CFGURL"]])>0) {
        $ARRAYuserData4term=ARRAYuserData4term($arrayTerm["tema_id"]);
        $termCreator=' ('.$ARRAYuserData4term["c_nombres"].' '.$ARRAYuserData4term["c_apellido"].')' ;
        $termMod=' ('.$ARRAYuserData4term["m_nombres"].' '.$ARRAYuserData4term["m_apellido"].')' ;
        $enabledXmlMetadata=$metadataSchemas;
    } else {
    $enabledXmlMetadata = (isset($CFG["ENABLES_XML_METADATA"]) && is_array($CFG["ENABLES_XML_METADATA"]))
        ? array_intersect($metadataSchemas, $CFG["ENABLES_XML_METADATA"])
        : array();
        $termCreator='';
        $termMod='';
    }

    $body.='<dt>'.mb_ucfirst(LABEL_Fecha).'</dt>' ;
    $body.='<dd>'.$fecha_crea["dia"].'-'.$fecha_crea["descMes"].'-'.$fecha_crea["ano"].' '.$termCreator.'</dd>' ;

    if ($arrayTerm["cuando_final"]) {
        $fecha_cambio=do_fecha($arrayTerm["cuando_final"]);
        $body.='<dt>'.mb_ucfirst(LABEL_fecha_modificacion).'</dt>' ;
        $body.='<dd>'.$fecha_cambio["dia"].'-'.$fecha_cambio["descMes"].'-'.$fecha_cambio["ano"].'  '.$termMod.'</dd>' ;
    }

    $body.='<dt class="estado_termino'.$arrayTerm["estado_id"].'">'.mb_ucfirst(arrayReplace(array("12","13","14"), array(LABEL_Candidato,LABEL_Aceptado,LABEL_Rechazado), $arrayTerm["estado_id"])).'</dt>' ;
    $body.='<dd class="estado_termino'.$arrayTerm["estado_id"].'">'.$fecha_estado["dia"].'-'.$fecha_estado["descMes"].'-'.$fecha_estado["ano"].'</dd>' ;

    $body.='<dt>'.mb_ucfirst(LABEL_totalTermsDescendants).'</dt>' ;
    $body.='<dd> '.cantChildTerms($arrayTerm["idTema"]).'</dd>' ;

    if (isset($_SESSION["CFG_ARK_NAAN"])) {
        $body.='<dt>ARK</dt>' ;
        $body.='<dd> <a id="uri_ark" href="'.$_SESSION["CFGURL"].'?ark='.'ark:/'.NAAN.$arrayTerm["tema_hash"].'">'.'ark:/'.NAAN.$arrayTerm["tema_hash"].'</a> '.HTMLcopyClick("uri_ark", array("isMetaTerm"=>0,"isValidTerm"=>1,"copy_click"=>1)) .'</dd>' ;
    }

    $body.='<dt>'.mb_ucfirst(LABEL_narrowerTerms).'</dt>' ;
    $body.='<dd>'.(($arrayCantRelaciones["cantNT"]) ? $arrayCantRelaciones["cantNT"] : 0).'</dd>' ;

    $body.='<dt>'.mb_ucfirst(LABEL_altTerms).'</dt>' ;
    $body.='<dd> '.(($arrayCantRelaciones["cantUF"]) ? $arrayCantRelaciones["cantUF"] : 0).'</dd>' ;

    $body.='<dt>'.mb_ucfirst(LABEL_relatedTerms).'</dt>' ;
    $body.='<dd> '.(($arrayCantRelaciones["cantRT"]) ? $arrayCantRelaciones["cantRT"] : 0).'</dd>' ;

    $body.='<dt>'.mb_ucfirst(LABEL_notes).' </dt>' ;
    $body.='<dd> '.count($arrayTerm["notas"]).'</dd>' ;

    if ($enabledXmlMetadata) {
        $body.='<dt>'.mb_ucfirst(LABEL_metadatos).'</dt>' ;
        $body.='<dd>' ;
        $body.='<ul class="list-inline" id="enlaces_xml">' ;
        if (in_array('bs8723', $enabledXmlMetadata, true)) {
            $body.='        <li><a class="btn btn-outline-secondary btn-xs" target="_blank" rel="nofollow" title="'.LABEL_verEsquema.' BS8723-5"  href="'.URL_BASE.'xml.php?schema=bs8723&term_id='.$arrayTerm["tema_id"].'">BS8723-5</a></li>' ;
        }
        if (in_array('dc', $enabledXmlMetadata, true)) {
            $body.='        <li><a class="btn btn-outline-secondary btn-xs" target="_blank" rel="nofollow" title="'.LABEL_verEsquema.' Dublin Core"  href="'.URL_BASE.'xml.php?schema=dc&term_id='.$arrayTerm["tema_id"].'">DC</a></li>' ;
        }
        if (in_array('mads', $enabledXmlMetadata, true)) {
            $body.='        <li><a class="btn btn-outline-secondary btn-xs"  target="_blank" rel="nofollow" title="'.LABEL_verEsquema.' MADS"  href="'.URL_BASE.'xml.php?schema=mads&term_id='.$arrayTerm["tema_id"].'">MADS</a></li>  ' ;
        }
        if (in_array('skos', $enabledXmlMetadata, true)) {
            $body.='        <li><a class="btn btn-outline-secondary btn-xs"  target="_blank" rel="nofollow" title="'.LABEL_verEsquema.' Skos"  href="'.URL_BASE.'xml.php?schema=skos&term_id='.$arrayTerm["tema_id"].'">SKOS-Core</a></li>' ;
        }
        if (in_array('ttl', $enabledXmlMetadata, true)) {
            $body.='        <li><a class="btn btn-outline-secondary btn-xs"  target="_blank" rel="nofollow" title="'.LABEL_verEsquema.' Turtle" href="'.URL_BASE.'xml.php?schema=ttl&term_id='.$arrayTerm["tema_id"].'">TTL</a></li>' ;
        }
        if (in_array('vdex', $enabledXmlMetadata, true)) {
            $body.='        <li><a class="btn btn-outline-secondary btn-xs"  target="_blank" title="'.LABEL_verEsquema.' IMS Vocabulary Definition Exchange (VDEX)"  href="'.URL_BASE.'xml.php?schema=vdex&term_id='.$arrayTerm["tema_id"].'">VDEX</a></li>' ;
        }
        if (in_array('xtm', $enabledXmlMetadata, true)) {
            $body.='        <li><a class="btn btn-outline-secondary btn-xs"  target="_blank" rel="nofollow" title="'.LABEL_verEsquema.' TopicMap"  href="'.URL_BASE.'xml.php?schema=xtm&term_id='.$arrayTerm["tema_id"].'">XTM</a></li>' ;
        }
        if (in_array('zthes', $enabledXmlMetadata, true)) {
            $body.='        <li><a class="btn btn-outline-secondary btn-xs"  target="_blank" rel="nofollow" title="'.LABEL_verEsquema.' Zthes" href="'.URL_BASE.'xml.php?schema=zthes&term_id='.$arrayTerm["tema_id"].'">Zthes</a></li>  ' ;
        }
        if (in_array('tbx', $enabledXmlMetadata, true)) {
            $body.='        <li><a class="btn btn-outline-secondary btn-xs"  target="_blank" rel="nofollow" title="'.LABEL_verEsquema.' TBX" href="'.URL_BASE.'xml.php?schema=tbx&term_id='.$arrayTerm["tema_id"].'">TBX</a></li>  ' ;
        }
        if (in_array('json', $enabledXmlMetadata, true)) {
            $body.='        <li><a class="btn btn-outline-secondary btn-xs"  target="_blank" rel="nofollow" title="'.LABEL_verEsquema.' JavaScript Object Notation" href="'.URL_BASE.'xml.php?schema=json&term_id='.$arrayTerm["tema_id"].'">JSON</a></li>  ' ;
        }
        if (in_array('jsonld', $enabledXmlMetadata, true)) {
            $body.='        <li><a class="btn btn-outline-secondary btn-xs"  target="_blank" rel="nofollow" title="'.LABEL_verEsquema.' JavaScript Object Notation for Linked Data" href="'.URL_BASE.'xml.php?schema=jsonld&term_id='.$arrayTerm["tema_id"].'">JSON-LD</a></li>  ' ;
        }
        $body.='</ul>' ;
        $body.='</dd>' ;
    }

    $body.='</dl> ' ;
    // fin Div pie de datos

    return $body;
}



/** estadística de términos según nivel de profundidad  */
function HTMLdeepStats()
{

    $sql=SQLTermDeep();

    $rows='<div class="table-responsive col-6 col-lg-4">
	  <table class="table table-bordered table-sm table-hover" summary="'.LABEL_termsXdeepLevel.'">
	  <thead><tr><tr><th>'.mb_ucfirst(LABEL_deepLevel).'</th><th>'.mb_ucfirst(LABEL_cantTerms).'</th></tr></thead>
	  <tbody>' ;
    while ($array=$sql->FetchRow()) {
        $rows.='<tr><td class="centrado">'.mb_ucfirst(LABEL_deepLevel).' '.$array["tdeep"].'</td><td class="centrado">'.$array["cant"].'</td>' ;
    };
    $rows.='</tbody>
		</table>
		</div>' ;

    return $rows;
}

function HTMLshowCode($arrayTerm,$editFlag=0)
{

    global $CFG;
    //Editor de código
    if (($editFlag==1) && ($CFG["_USE_CODE"]=='1')) {
        $rows='<div title="term code, click to edit" class="editable_textarea" id="code_tema'.$arrayTerm["tema_id"].'">'.$arrayTerm["code"].'</div>' ;
    } elseif ($CFG["_SHOW_CODE"]=='1') {
        $rows=' '.$arrayTerm["code"].' ' ;
    } else {
        return;
    }

    return $rows;
}



function HTMLduplicatedTermsAlert($arrayDuplicatedTerms)
{

    $cantDuplicated=count($arrayDuplicatedTerms);

    $rows = '<div class="alert alert-danger" role="alert">' ;
    $rows.= '<h4>'.mb_ucfirst(LABEL_duplicatedTerms).': '.$cantDuplicated.'</h4>' ;
    $rows.='<ul>' ;
    foreach ($arrayDuplicatedTerms as $term_id => $term) {
        $rows.= '<li>'.HTMLlinkTerm(array("tema_id"=>$term_id,"tema"=>$term)).'</li>' ;
    }
    $rows.='</ul>' ;
    $rows.= '<p>'.MSG_duplicatedTerms.'</p>' ;
    $rows.='</div>' ;

    return array("type_error"=>'duplicatedTerms',
                 "html"=>$rows)    ;
}


function HTMLlinkTerm($arrayTerm, $arg = array())
{

    $class=(strlen(array2value("style", $arg))>0) ? $arg["style"] : '' ;

    $class.=(array2value("isMetaTerm",$arrayTerm)==1) ? ' metaTerm' : '' ;

    $term = html_entity_decode((string) $arrayTerm["tema"], ENT_QUOTES | ENT_HTML5, "UTF-8");
    $termHtml = htmlspecialchars($term, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
    $safeClass = htmlspecialchars(trim($class), ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
    $termId = (int) $arrayTerm["tema_id"];

    $url_parts=parse_url($_SESSION["CFGURL"]) ;
    $baseURL = $url_parts['scheme'] . '://' . $url_parts['host']
        . (isset($url_parts['port']) ? ':' . $url_parts['port'] : '')
        . ($url_parts['path'] ?? '');

    $arg["modal"]=array2value("modal", $arg) ;
    //if is modal link
    if ($arg["modal"]==1) {
        $href = $baseURL.'modal.php?tema='.$termId;
        return '<a href="'.htmlspecialchars($href, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8").'" class="modalTrigger '.$safeClass.'">'.$termHtml.'</a>' ;
    }

    $urlTerm=$baseURL.'index.php?tema='.$termId.'&/'.string2url($term);


    return '<a class="'.$safeClass.'" href="'.htmlspecialchars($urlTerm, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8").'" title="'.htmlspecialchars(LABEL_verDetalle.$term, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8").'" lang="'.htmlspecialchars((string) ($arrayTerm["lang"] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8").'">'.$termHtml.'</a>' ;
}


/** gloss notes */
function makeGlossary($notesType = array("NA"), $params = array())
{

    //default params
    $format=(in_array($params["format"], array("json"))) ? $params["format"] : 'json' ;
    $altTerms=(in_array($params["altTerms"], array(1,0))) ? $params["altTerms"] : 0;

    $arrayTerm=array(); // term array
    $arrayNoteType=array(); // available notes type
    $myArrayNotesType=array(); // notes type for use in glossary


    $sqlCantNotas=SQLcantNotas();
    while ($arrayCantNotas=$sqlCantNotas->FetchRow()) {
        array_push($arrayNoteType, $arrayCantNotas["tipo_nota"]);
    };

    //eval if there are any of selected note type
    foreach ($notesType as $noteType) {
        if (in_array($noteType, $arrayNoteType)) {
            array_push($myArrayNotesType, $noteType);
        }
    }

    //ask for prefered terms
    $sql=SQLreportTerminosPreferidos();
    while ($array=$sql->FetchRow()) {
        $description='' ; //empty term description
        if (count($myArrayNotesType)>0) {
            $sqlNotas=SQLdatosTerminoNotas($array["id"], $myArrayNotesType);
            while ($arrayNote=$sqlNotas->FetchRow()) {
                $description.=$arrayNote["nota"].' ' ;
            }
        }
        //only if there are note
        if (strlen($description)>0) {
            $arrayTerm[]=array("term"=>$array["tema"],
            "description"=>html2txt($description));


            //include UF terms
            if ($altTerms==1) {
                $sqlAltTerms=SQLverTerminoRelaciones($array["id"]);

                while ($arrayAltTerms=$sqlAltTerms->FetchRow()) {
                    if ($arrayAltTerms["t_relacion"]=='4') {
                           $arrayTerm[]=array("term"=>$arrayAltTerms["tema"],
                            "description"=>html2txt($description));
                    }
                }
            }//end if uf
        }//en if description
    }
    return json_encode($arrayTerm);
}



/** Inline SVG icon (Bootstrap Icons, MIT licence) */
function HTMLicon($name)
{
    $paths = array(
        'fire' => 'M8 16c3.314 0 6-2 6-5.5 0-1.5-.5-4-2.5-6 .25 1.5-1.25 2-1.25 2C11 4 9 .5 6 0c.357 2 .5 4-2 6-1.25 1-2 2.729-2 4.5C2 14 4.686 16 8 16m0-1c-1.657 0-3-1-3-2.75 0-.75.25-2 1.25-3C6.125 10 7 10.5 7 10.5c-.375-1.25.5-3.25 2-3.5-.179 1-.25 2 1 3 .625.5 1 1.364 1 2.25C11 14 9.657 15 8 15',
        'share' => 'M13.5 1a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3M11 2.5a2.5 2.5 0 1 1 .603 1.628l-6.718 3.12a2.5 2.5 0 0 1 0 1.504l6.718 3.12a2.5 2.5 0 1 1-.488.876l-6.718-3.12a2.5 2.5 0 1 1 0-3.256l6.718-3.12A2.5 2.5 0 0 1 11 2.5m-8.5 4a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3m11 5.5a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3',
        'download' => 'M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5|M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708z',
        'list' => 'M5 11.5a.5.5 0 0 1 .5-.5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h9a.5.5 0 0 1 0 1h-9a.5.5 0 0 1-.5-.5m-3 1a1 1 0 1 0 0-2 1 1 0 0 0 0 2m0 4a1 1 0 1 0 0-2 1 1 0 0 0 0 2m0 4a1 1 0 1 0 0-2 1 1 0 0 0 0 2',
        'tree' => 'M6 3.5A1.5 1.5 0 0 1 7.5 2h1A1.5 1.5 0 0 1 10 3.5v1A1.5 1.5 0 0 1 8.5 6v1H14a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-1 0V8h-5v.5a.5.5 0 0 1-1 0V8h-5v.5a.5.5 0 0 1-1 0v-1A.5.5 0 0 1 2 7h5.5V6A1.5 1.5 0 0 1 6 4.5zM8.5 5a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5h-1a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5zM0 11.5A1.5 1.5 0 0 1 1.5 10h1A1.5 1.5 0 0 1 4 11.5v1A1.5 1.5 0 0 1 2.5 14h-1A1.5 1.5 0 0 1 0 12.5zm1.5-.5a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5zm4.5.5A1.5 1.5 0 0 1 7.5 10h1a1.5 1.5 0 0 1 1.5 1.5v1A1.5 1.5 0 0 1 8.5 14h-1A1.5 1.5 0 0 1 6 12.5zm1.5-.5a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5zm4.5.5a1.5 1.5 0 0 1 1.5-1.5h1a1.5 1.5 0 0 1 1.5 1.5v1a1.5 1.5 0 0 1-1.5 1.5h-1a1.5 1.5 0 0 1-1.5-1.5zm1.5-.5a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5z',
        'copy' => 'M4 1.5H3a2 2 0 0 0-2 2V14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V3.5a2 2 0 0 0-2-2h-1v1h1a1 1 0 0 1 1 1V14a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1V3.5a1 1 0 0 1 1-1h1z|M9.5 1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-3a.5.5 0 0 1-.5-.5v-1a.5.5 0 0 1 .5-.5zm-3-1A1.5 1.5 0 0 0 5 1.5v1A1.5 1.5 0 0 0 6.5 4h3A1.5 1.5 0 0 0 11 2.5v-1A1.5 1.5 0 0 0 9.5 0z',
        'remove' => 'M2.146 2.854a.5.5 0 1 1 .708-.708L8 7.293l5.146-5.147a.5.5 0 0 1 .708.708L8.707 8l5.147 5.146a.5.5 0 0 1-.708.708L8 8.707l-5.146 5.147a.5.5 0 0 1-.708-.708L7.293 8z',
        'rss' => 'M14 1a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1zM2 0a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V2a2 2 0 0 0-2-2z|M5.5 12a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0m-3-8.5a1 1 0 0 1 1-1c5.523 0 10 4.477 10 10a1 1 0 1 1-2 0 8 8 0 0 0-8-8 1 1 0 0 1-1-1m0 4a1 1 0 0 1 1-1 6 6 0 0 1 6 6 1 1 0 1 1-2 0 4 4 0 0 0-4-4 1 1 0 0 1-1-1'
    );
    if (!isset($paths[$name])) {
        return '';
    }
    $d = '';
    foreach (explode('|', $paths[$name]) as $p) {
        $d .= '<path d="'.$p.'"/>';
    }
    return '<svg xmlns="http://www.w3.org/2000/svg" width="1em" height="1em" fill="currentColor" viewBox="0 0 16 16" aria-hidden="true" style="vertical-align:-.125em">'.$d.'</svg>';
}


function HTMLheader($metadata)
{
GLOBAL $CFG;

    $rows='<meta charset="utf-8"><meta http-equiv="X-UA-Compatible" content="IE=edge"><meta name="viewport" content="width=device-width, initial-scale=1">' ;
    //    <!-- Latest compiled and minified CSS -->
    if ($CFG["USE_CDN"]==1) {
        $rows.='<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">' ;
    } else {
        $rows.='<link rel="stylesheet" href="'.T3_WEBPATH.'bootstrap/css/bootstrap.min.css">' ;
    }
    $rows.='<link href="'.T3_WEBPATH.'css/t3style.css" rel="stylesheet">' ;
    $rows.=$metadata["metadata"];
    $rows.=' <link type="image/x-icon" href="'.T3_WEBPATH.'images/tematres.ico" rel="icon" /><link type="image/x-icon" href="'.T3_WEBPATH.'images/tematres.ico" rel="shortcut icon" />' ;
    $rows.=' <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">' ;
    /* define url BASE to links and cross origin 
        $rows.='   <base href="'.getURLbase().'">' ;
    */
    return $rows;
}



function HTMLnavHeader()
{

    global $CFG;

    if (!isset($_SESSION[$_SESSION["CFGURL"]]["HTMLextraHeader"])) {
        $_SESSION[$_SESSION["CFGURL"]]["HTMLextraHeader"]=HTMLextraDataHeader($CFG);
    }

    $focus=(array2value("taskSearch",$_GET)=='1') ? 'autofocus':'' ;

    // here img
    $rows='<div class="container">
          <div class="header">
              <h1><a href="'.URL_BASE.'index.php" title="'.$_SESSION["CFGTitulo"].': '.MENU_ListaSis.'">'.$_SESSION["CFGTitulo"].'</a></h1>
              '.$_SESSION[$_SESSION["CFGURL"]]["HTMLextraHeader"].'
         </div>
        </div>' ;


    $rows.='<nav class="navbar navbar-expand-md navbar-dark bg-dark" role="navigation">
  <div class="container">
    <a class="navbar-brand" title="'.MENU_Inicio.' '.$_SESSION["CFGTitulo"].'" href="'.URL_BASE.'index.php">'.MENU_Inicio.'</a>
    <button type="button" class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#navbar-collapsible" aria-controls="navbar-collapsible" aria-expanded="false" aria-label="'.LABEL_toggleNavigation.'">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="navbar-collapse collapse" id="navbar-collapsible">
      <ul class="navbar-nav me-auto">' ;

                //hay sesion de usuario
    if (evalUserLevel($_SESSION[$_SESSION["CFGURL"]])>0) {
        $rows.=HTMLmainMenu();
    } else {//no hay session de usuario
        $rows.='<li class="nav-item"><a class="nav-link" href="login-modal.php" title="'.MENU_MiCuenta.'" data-bs-toggle="modal" data-bs-target="#remoteModal">'.MENU_MiCuenta.'</a></li>' ;
    };

    $rows.='</ul>
      <form method="get" id="simple-search" name="simple-search" action="'.URL_BASE.'index.php" class="d-flex flex-grow-1 me-3" role="search">
        <input class="form-control me-2" id="query" name="'.FORM_LABEL_buscar.'"  type="search" aria-label="'.LABEL_Buscar.'" '.$focus.'>
        <input class="btn btn-secondary" type="submit" value="'.LABEL_Buscar.'" />
        <input type="hidden" name="taskSearch" id="taskSearch" value="1" />
      </form>
      <ul class="navbar-nav">
        <li class="nav-item"><a class="nav-link" title="'.LABEL_busqueda.'" href="'.URL_BASE.'index.php?xsearch=1">'.mb_ucfirst(LABEL_BusquedaAvanzada).'</a></li>
        <li class="nav-item"><a class="nav-link" title="'.MENU_Sobre.'" href="'.URL_BASE.'sobre.php">'.MENU_Sobre.'</a></li>
      </ul>
    </div>
  </div>
</nav>
<div class="modal fade" id="remoteModal" tabindex="-1" aria-labelledby="remoteModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content"></div>
  </div>
</div>' ;

    return $rows;
}



function HTMLjsInclude()
{

    global $CFG;

    // <!-- jQuery (necessary for Bootstrap's JavaScript plugins) -->
    $rows='<script type="text/javascript" src="'.T3_WEBPATH.'jq/lib/jquery-3.7.1.min.js"></script>' ;
    //$rows.='<script src="'.T3_WEBPATH.'jq/lib/jquery-migrate-4.0.2.min.js"></script>';
    if ($CFG["USE_CDN"]==1) {
        $rows.='<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js" integrity="sha384-FKyoEForCGlyvwx9Hj09JcYn3nv7wiPVlz7YYwJrWVcXK/BmnVDxM+D2scQbITxI" crossorigin="anonymous"></script>' ;
    } else {
        $rows.='<script src="'.T3_WEBPATH.'bootstrap/js/bootstrap.bundle.min.js"></script>' ;
    }
    // <!-- Include all compiled plugins (below), or include individual files as needed -->
    $rows.='<script type="text/javascript" src="'.T3_WEBPATH.'jq/jquery.autocomplete.min.js"></script>
		 <script type="text/javascript" src="'.T3_WEBPATH.'jq/jquery.mockjax.js"></script>
		 <script type="text/javascript" src="'.T3_WEBPATH.'jq/tree.jquery.js"></script>
		 <script type="text/javascript" src="'.T3_WEBPATH.'jq/clipboard.min.js"></script>

		 <link rel="stylesheet" type="text/css" href="'.T3_WEBPATH.'css/jquery.autocomplete.css" />
		 <link rel="stylesheet" type="text/css" href="'.T3_WEBPATH.'css/jqtree.css" />' ;
	//not in use	 <link type="text/css" src="'.T3_WEBPATH.'bootstrap/forms/css/styles.css"/>' ;

    if (evalUserLevel($_SESSION[$_SESSION["CFGURL"]])>0) {
        //<!-- Load TinyMCE -->
        $rows.='<script type="text/javascript" src="'.T3_WEBPATH.'tinymce/tinymce.min.js"></script>' ;
        //<!-- /TinyMCE -->

        $rows.='	<link type="text/css" href="'.T3_WEBPATH.'jq/theme/ui.all.css" media="screen" rel="stylesheet" />
	<script type="text/javascript" src="'.T3_WEBPATH.'jq/jquery.jeditable.mini.js" charset="utf-8"></script>' ;
    }

    $rows.='<script type="application/javascript" src="'.URL_BASE.'js.php" charset="utf-8"></script>
		<script type="text/javascript" src="'.T3_WEBPATH.'forms/jquery.validate.min.js"></script>
		<script type="text/javascript" src="'.T3_WEBPATH.'jq/tagcloud.js"></script>' ;

    if (strtolower(substr($_SESSION[$_SESSION["CFGURL"]]["lang"][2], 0,2))!=='en') {
        // the messages file of the language as it exists: messages_xx-YY.js, messages_xx_YY.js or messages_xx.js (none for some, e.g. gl)
        $lang_code=$_SESSION[$_SESSION["CFGURL"]]["lang"][2];
        foreach (array($lang_code, str_replace('-', '_', $lang_code), substr($lang_code, 0, 2)) as $messages_code) {
            if (is_file(T3_ABSPATH.'common/forms/localization/messages_'.$messages_code.'.js')) {
                $rows.='<script src="'.T3_WEBPATH.'forms/localization/messages_'.$messages_code.'.js" type="text/javascript"></script>' ;
                break;
            }
        }
    }

    $rows.='<script type="text/javascript">
    	var clipboard = new ClipboardJS(\'.copy-clipboard\');
	  	$("#remoteModal").on("show.bs.modal", function (e) { if (e.relatedTarget) { $(this).find(".modal-content").load($(e.relatedTarget).attr("href")); } });
	  	$(".dropdown-submenu > a").attr("aria-expanded", "false").on("click", function (e) {
			e.preventDefault(); e.stopPropagation();
			var $li = $(this).parent(), open = !$li.hasClass("show");
			$li.siblings(".dropdown-submenu").add($li.find(".dropdown-submenu")).removeClass("show").children("a").attr("aria-expanded", "false");
			$li.toggleClass("show", open); $(this).attr("aria-expanded", open ? "true" : "false");
		});
		// keys inside a submenu: handled here, before the Bootstrap dropdown handler (capture phase on document) gets them
		window.addEventListener("keydown", function (e) {
			var menu = e.target.closest && e.target.closest(".dropdown-submenu > .dropdown-menu");
			if (!menu || ["ArrowUp", "ArrowDown", "Escape"].indexOf(e.key) < 0) return;
			e.preventDefault(); e.stopPropagation();
			var $items = $(menu).children("li").children("a");
			if (e.key === "Escape") { $(menu).prev("a").trigger("click").trigger("focus"); return; }
			var i = $items.index(e.target) + (e.key === "ArrowDown" ? 1 : -1);
			$items.eq(Math.max(0, Math.min(i, $items.length - 1))).trigger("focus");
		}, true);
	  	$(".dropdown").on("hide.bs.dropdown", function () { $(this).find(".dropdown-submenu").removeClass("show").children("a").attr("aria-expanded", "false"); });
		document.querySelectorAll(\'[data-bs-toggle="tooltip"]\').forEach(function (el) { new bootstrap.Tooltip(el); });
		document.addEventListener(\'invalid\', function (e) { var f = e.target.form; if (f && f.matches(\'[data-toggle="validator"]\')) { f.classList.add(\'was-validated\'); $(e.target).closest(".row").find(".with-errors").text(e.target.validationMessage); } }, true);
		$(\'form[data-toggle="validator"]\').on("input change", function () {
			$(this).find("[data-match]").each(function () { this.setCustomValidity(this.value === $(this.getAttribute("data-match")).val() ? "" : this.getAttribute("data-match-error")); });
			if ($(this).hasClass("was-validated")) $(this).find(".with-errors").each(function () { var f = $(this).closest(".row").find("input, select, textarea")[0]; $(this).text(f && !f.validity.valid ? f.validationMessage : ""); });
		}).trigger("input");
		$("#tagcloud a").tagcloud({
		size: {start: 12, end: 36, unit: "px"},
		color: {start: "#3498DB", end: "#46CFB0"}
		});';

    $rows.='</script>' ;


    if ($CFG["GA_TRACKING_ID"]!=='0') {
        $rows.='<!-- Google Analytics -->' ;
        $rows.='<script async src="https://www.googletagmanager.com/gtag/js?id='.$CFG["GA_TRACKING_ID"].'"></script>
			<script>
			  window.dataLayer = window.dataLayer || [];
			  function gtag(){dataLayer.push(arguments);}
			  gtag(\'js\', new Date());
			  gtag(\'config\', \''.$CFG["GA_TRACKING_ID"].'\');
			</script>
			<!-- Google Analytics -->' ;
    }

    //scritp to export form
    if ((evalUserLevel($_SESSION[$_SESSION["CFGURL"]])==1) & (array2value("doAdmin",$_GET)=='export')) {
        $rows.='<script type=\'text/javascript\'>//<![CDATA[
							$(window).on("load",function(){
							$(\'#dis\').bind(\'change\', function(event) {
							    var x = $(\'#dis\').val();
							    if ((x == "txt") || (x == "spdf") || (x == "rpdf")) {
							        $(\'#txt_config\').show();
							    }else{
							        $(\'#txt_config\').hide();
							    }
							    if ((x == "txt") || (x == "rpdf")) {
							        $(\'#txt_config2\').show();
							    } else {
							        $(\'#txt_config2\').hide();
							    }
							    if (x == "rfile") {
							        $(\'#skos_config\').show();
							    } else{
							        $(\'#skos_config\').hide();
							    }
							});
							});//]]>
					</script>' ;
    };

    return $rows;
}

// specific note types for contextual term definition
function TXTtermDefinition($array, $noteType = array("DF","NA","SN"))
{

    if (count($array["notas"])==0) {
        return;
    }

    for ($iNota=0; $iNota<(count($array["notas"])); ++$iNota) {
        if ($array["notas"][$iNota]["id"]) {
            if ((in_array($array["notas"][$iNota]["tipoNota"], $noteType)) && ($array["notas"][$iNota]["lang_nota"]==$_SESSION["CFGIdioma"])) {
                  $body.=html2txt($array["notas"][$iNota]["nota"]).' ' ;
            }
        };// fin del for
    };
    return $body;
};


function HTMLdisplayRandomTerm($noteType = "NA")
{
    $sql=SQLrandomTerms($noteType);

    if(!is_object($sql)) return;

    $arrayTerm=$sql->FetchRow();
    $ARRAYdatosTermino=ARRAYverDatosTermino($arrayTerm["term_id"]);
    for ($iNota=0; $iNota<(count($ARRAYdatosTermino["notas"])); ++$iNota) {
            if (($ARRAYdatosTermino["notas"][$iNota]["tipoNota"]==$noteType) && ($ARRAYdatosTermino["notas"][$iNota]["lang_nota"]==$_SESSION["CFGIdioma"])) {
                  $notes.=sanitizeNoteHTML(wiki2link($ARRAYdatosTermino["notas"][$iNota]["nota"])).' ' ;
            };// fin del for
    }

    $rows='<section class="card border-0 bg-body-tertiary shadow-sm mb-4"
     aria-labelledby="featured-term-title"> <div class="card-body p-3 p-md-4"><h2 id="featured-term-title" class="card-title h3 mb-3">' ;
    $rows.='  '.mb_ucfirst($arrayTerm["tema"]).'</h2>' ;
    $rows.='      <div class="glossNote card-text mb-4"><p class="mb-2">'.$notes.'</p>' ;
    $rows.='    <div class="d-grid d-sm-block"><a class="btn btn-primary" href="'.URL_BASE.'index.php?tema='.$arrayTerm["term_id"].'" title="'.mb_ucfirst(LABEL_Detalle).' '.$arrayTerm["tema"].'">'.mb_ucfirst(LABEL_Detalle).'</a></div>';
    $rows.='  </div></section>' ;

    if ($iNota>0) {
        return $rows;
    }
}


//redact extra link and image for header
function HTMLextraDataHeader($CFG)
{
    $url_logo='';
    //Check if there are data
    if (strlen($CFG["HEADER_EXTRA"]["LINK_IMG"])>0) {
        if (URL_exists($CFG["HEADER_EXTRA"]["LINK_IMG"])) {
            $url_logo='<img src="'.$CFG["HEADER_EXTRA"]["LINK_IMG"].'" height="50px" alt="'.$CFG["HEADER_EXTRA"]["LINK_TITLE"].'">' ;
        }

        ///make link
        if (strlen($CFG["HEADER_EXTRA"]["LINK_URL"])>0) {
            $url_logo='<a href="'.$CFG["HEADER_EXTRA"]["LINK_URL"].'" title="'.$CFG["HEADER_EXTRA"]["LINK_TITLE"].'">'.$url_logo.'</a>' ;
        }
    }
    return $url_logo;
}





//select target vocabulary in trad module
function HTMLselectTargetVocabulary($tvocab_id = "")
{

    $sql=SQLinternalTargetVocabs();

    if (SQLcount($sql)=='0') {
        //No hay vocabularios de referencia, solo vocabulario principal
        $rows.=HTMLalertNoTargetVocabularyPivotModel($tvocab_id);
    } else {
        $rows.='<table class="table table-striped table-bordered table-sm table-hover">
		<thead>
		<tr>
			<th>'.mb_ucfirst(LABEL_vocabulario_referencia).'</th>
			<th>'.mb_ucfirst(LABEL_cantTerms).'</th>
		</tr>
		</thead>
		<tbody>' ;
        while ($array = $sql->FetchRow()) {
            $rows.= '<tr>' ;
            $rows.=  '     <td><a href="'.URL_BASE.'index.php?mod=trad&amp;tvocab_id='.$array["tvocab_id"].'" title="'.$array["titulo"].'">'.$array["titulo"].'</a> ('.strtoupper($array["idioma"]).')</td>' ;
            $rows.=  '      <td>'.$array["cant"].'</td>' ;
            $rows.=  '</tr>' ;
        };
        $rows.='        </tbody></table>' ;
        $rows.='</div>' ;
    }

    return $rows;
}


/** Alphabetic list of terms to browse table */
function HTMLalphaListTerms4map($tvocab_id, $filterEQ, $char = "")
{

    $sqlMenuAlfabetico=SQLlistaABCPreferedTerms($char);


    if (SQLcount($sqlMenuAlfabetico)>0) {
        $rows.='<ul class="pagination pagination-sm">' ;

        while ($datosAlfabetico = $sqlMenuAlfabetico->FetchRow()) {
            $datosAlfabetico[0]=isValidLetter($datosAlfabetico[0]);

            //is a valid letter
            if (strlen($datosAlfabetico[0])>0) {
                $class = ($datosAlfabetico[1]==0)  ? '' : 'active' ;

                if (!ctype_digit($datosAlfabetico[0])) {
                    $menuAlfabetico.='<li class="page-item '.$class.'">' ;
                    $menuAlfabetico.='    <a class="page-link" title="'.LABEL_verTerminosLetra.' '.$datosAlfabetico[0].'" href="'.URL_BASE.'index.php?letra2trad='.$datosAlfabetico[0].'&tvocab_id='.$tvocab_id.'&mod=trad">'.$datosAlfabetico[0].'</a>' ;
                    $menuAlfabetico.='</li>' ;
                } else {
                    $menuNoAlfabetico='<li class="page-item '.$class.'">' ;
                    $menuNoAlfabetico.='    <a class="page-link" title="'.LABEL_verTerminosLetra.' '.$datosAlfabetico[0].'" href="'.URL_BASE.'index.php?letra2trad='.$datosAlfabetico[0].'&tvocab_id='.$tvocab_id.'&mod=trad">0-9</a>' ;
                    $menuNoAlfabetico.='</li>' ;
                }
            }
        };//fin del while
    }

    $menuAlfabetico='<div class="text-center"><ul class="pagination pagination-sm justify-content-center">'.$menuNoAlfabetico.$menuAlfabetico.'</ul></div>' ;
    return $menuAlfabetico;
};


/** Armador DE HTML CON DATOS DEL TERMINO */
function HTMLsimpleTerm($arrayTerm)
{
    global $CFG;
    $iNT=0;
    $iBT=0;
    $iRT=0;
    $iUF=0;

    //Terminos específicos
    $sqlNT=SQLverTerminosE($arrayTerm["arraydata"]["tema_id"]);

    while ($datosNT=$sqlNT->FetchRow()) {
        $iNT=++$iNT;
        $css_class_MT=($datosNT["isMetaTerm"]==1) ? ' class="metaTerm" ' : '' ;

        $row_NT.=' <li '.$css_class_MT.' id="t'.$datosNT["id_tema"].'"><abbr class="thesacronym'.HTMLclassHiddenAcronym().'" id="r'.$datosNT["rel_id"].'" title="'.TE_termino.' '.$datosNT["rr_value"].'" lang="'.LANG.'">'.TE_acronimo.$datosNT["rr_code"].'</abbr> ' ;
        //ver  código
        $row_NT.=($CFG["_SHOW_CODE"]=='1') ? ' '.$datosNT["code"].' ' : '' ;

        $row_NT.=$datosNT["tema"].'</li>' ;
    };
    // Terminos TG, UF y TR
    $sqlTotalRelacionados=SQLverTerminoRelaciones($arrayTerm["arraydata"]["tema_id"]);

    while ($datosTotalRelacionados= $sqlTotalRelacionados->FetchRow()) {
        $classAcrnoyn='thesacronym'.HTMLclassHiddenAcronym() ;
        // Change to metaTerm attributes
        if (($datosTotalRelacionados["BT_isMetaTerm"]==1)) {
            $css_class_MT= ' class="metaTerm" ' ;
            $label_MT=NOTE_isMetaTerm;
        } else {
            $css_class_MT= '' ;
            $label_MT='' ;
        }


        switch ($datosTotalRelacionados["t_relacion"]) {
            case '3':// TG
                $iBT=++$iBT;
                $row_BT.='<li><abbr class="'.$classAcrnoyn.'" id="edit_rel_id'.$datosTotalRelacionados["rel_id"].'" style="display: inline" title="'.TG_termino.' '.$datosTotalRelacionados["rr_value"].'" lang="'.LANG.'">'.TG_acronimo.$datosTotalRelacionados["rr_code"].'</abbr>  '.$datosTotalRelacionados["tema"].'</li>' ;
                break;

            case '4':// UF
                //hide hidden equivalent terms
                $iUF=++$iUF;
                $row_UF.='<li><abbr class="'.$classAcrnoyn.'" id="edit_rel_id'.$datosTotalRelacionados["rel_id"].'" style="display: inline" title="'.UP_termino.' '.$datosTotalRelacionados["rr_value"].'" lang="'.LANG.'">'.UP_acronimo.$datosTotalRelacionados["rr_code"].'</abbr>   '.$datosTotalRelacionados["tema"].'</li>' ;
                break;

            case '2':// TR
                $iRT=++$iRT;
                $row_RT.='<li><abbr class="'.$classAcrnoyn.'" id="edit_rel_id'.$datosTotalRelacionados["rel_id"].'" style="display: inline" title="'.TR_termino.' '.$datosTotalRelacionados["rr_value"].'" lang="'.LANG.'">'.TR_acronimo.$datosTotalRelacionados["rr_code"].'</abbr>  '.$datosTotalRelacionados["tema"].'</li>' ;
                break;
        }
    };


    $BTrows=($iBT>0) ? '<h4>'.mb_ucfirst(LABEL_broatherTerms).'</h4><ul class="list-unstyled" id="bt_data">'.$row_BT.'</ul>' :'' ;
    $NTrows=($iNT>0) ? '<h4>'.mb_ucfirst(LABEL_narrowerTerms).'</h4><ul class="list-unstyled" id="nt_data">'.$row_NT.'</ul>':'' ;
    $RTrows=($iRT>0) ? '<h4>'.mb_ucfirst(LABEL_relatedTerms).'</h4><ul class="list-unstyled" id="rt_data">'.$row_RT.'</ul>':'' ;
    $UFrows=($iUF>0) ? '<h4>'.mb_ucfirst(LABEL_nonPreferedTerms).'</h4><ul class="list-unstyled" id="uf_data">'.$row_UF.'</ul>':'' ;

    return array("BTrows"=>$BTrows,
               "NTrows"=>$NTrows,
               "RTrows"=>$RTrows,
               "UFrows"=>$UFrows
             );
}

/**
 * Genera el HTML para las relaciones de un término extranjero (término foráneo) de forma simple.
 *
 * Esta función procesa las diferentes relaciones de un término (términos más específicos,
 * más generales, relacionados y no preferidos) y genera el código HTML correspondiente
 * para cada tipo de relación, organizado en listas con sus respectivos encabezados.
 *
 * @param array $arrayTerm Array asociativo que contiene las diferentes relaciones del término.
 *                         Debe incluir las siguientes claves:
 *                         - 'ttermNT': Array de términos más específicos (narrower terms)
 *                         - 'ttermBT': Array de términos más generales (broader terms)
 *                         - 'ttermRT': Array de términos relacionados (related terms)
 *                         - 'ttermUF': Array de términos no preferidos (non-preferred terms)
 *                         Cada sub-array debe contener elementos con 'term_id', 'rtype' y 'string'.
 * @param string $URL_ttermData URL para obtener datos del término (no utilizada directamente
 *                              en la función pero disponible para contexto).
 *
 * @return array Array asociativo con el HTML generado para cada tipo de relación:
 *               - 'BTrows': HTML de términos más generales
 *               - 'NTrows': HTML de términos más específicos
 *               - 'RTrows': HTML de términos relacionados
 *               - 'UFrows': HTML de términos no preferidos
 *               Cada valor contiene el HTML completo con encabezado y lista, o cadena vacía
 *               si no existe ese tipo de relación.
 *
 * @global string $css_class_MT Clase CSS para los elementos de la lista (debe estar definida
 *                              en el ámbito global).
 *
 * @uses LABEL_narrowerTerms Etiqueta para "Términos más específicos".
 * @uses LABEL_broatherTerms Etiqueta para "Términos más generales".
 * @uses LABEL_relatedTerms Etiqueta para "Términos relacionados".
 * @uses LABEL_nonPreferedTerms Etiqueta para "Términos no preferidos".
 * @uses TE_termino Texto para el título del acrónimo de términos específicos.
 * @uses TE_acronimo Acrónimo para términos específicos.
 * @uses TG_acronimo Acrónimo para términos generales.
 * @uses TR_acronimo Acrónimo para términos relacionados.
 * @uses UP_acronimo Acrónimo para términos no preferidos.
 *
 * @note Las constantes y variables globales utilizadas deben estar definidas previamente
 *       en el sistema (LABEL_*, TE_termino, TE_acronimo, TG_acronimo, TR_acronimo,
 *       UP_acronimo, $css_class_MT).
 */
function HTMLsimpleForeignTerm($arrayTerm, $URL_ttermData)
{
    $NTrows='' ;
    $BTrows='' ;
    $RTrows='' ;
    $UFrows='' ;

    if (is_array($arrayTerm["ttermNT"])) {
        foreach ($arrayTerm["ttermNT"] as $eachTerm) {
                      $row_NT.=' <li '.$css_class_MT.' id="t'.$eachTerm["term_id"].'"><abbr class="thesacronym'.HTMLclassHiddenAcronym().'"  title="'.TE_termino.' '.$eachTerm["rtype"].'">'.TE_acronimo.$eachTerm["rtype"].'</abbr> '.$eachTerm["string"].'</li>' ;
        }
        $NTrows='<h4>'.mb_ucfirst(LABEL_narrowerTerms).'</h4><ul class="list-unstyled" id="nt_data">'.$row_NT.'</ul>' ;
    }

    if (is_array($arrayTerm["ttermBT"])) {
        foreach ($arrayTerm["ttermBT"] as $eachTerm) {
                      $row_BT.=' <li '.$css_class_MT.' id="t'.$eachTerm["term_id"].'"><abbr class="thesacronym'.HTMLclassHiddenAcronym().'"  title="'.TG_acronimo.' '.$eachTerm["rtype"].'">'.TG_acronimo.$eachTerm["rtype"].'</abbr> '.$eachTerm["string"].'</li>' ;
        }
        $BTrows='<h4>'.mb_ucfirst(LABEL_broatherTerms).'</h4><ul class="list-unstyled" id="bt_data">'.$row_BT.'</ul>' ;
    }

    if (is_array($arrayTerm["ttermRT"])) {
        foreach ($arrayTerm["ttermRT"] as $eachTerm) {
                      $row_RT.=' <li '.$css_class_MT.' id="t'.$eachTerm["term_id"].'"><abbr class="thesacronym'.HTMLclassHiddenAcronym().'"  title="'.TR_acronimo.' '.$eachTerm["rtype"].'">'.TR_acronimo.$eachTerm["rtype"].'</abbr> '.$eachTerm["string"].'</li>' ;
        }
        $RTrows='<h4>'.mb_ucfirst(LABEL_relatedTerms).'</h4><ul class="list-unstyled" id="rt_data">'.$row_RT.'</ul>' ;
    }

    if (is_array($arrayTerm["ttermUF"])) {
        foreach ($arrayTerm["ttermUF"] as $eachTerm) {
                      $row_UF.=' <li  id="t'.$eachTerm["term_id"].'"><abbr class="thesacronym'.HTMLclassHiddenAcronym().'"  title="'.UP_acronimo.' '.$eachTerm["rtype"].'">'.UP_acronimo.$eachTerm["rtype"].'</abbr> '.$eachTerm[string].'</li>' ;
        }
        $UFrows='<h4>'.mb_ucfirst(LABEL_nonPreferedTerms).'</h4><ul class="list-unstyled" id="uf_data">'.$row_UF.'</ul>' ;
    }

    return array("BTrows"=>$BTrows,"NTrows"=>$NTrows,"RTrows"=>$RTrows,"UFrows"=>$UFrows);
}


/**
 * Genera el resumen HTML de un vocabulario o tesauro con todas sus estadísticas y metadatos.
 *
 * Esta función construye una tabla HTML que muestra información detallada sobre el vocabulario,
 * incluyendo metadatos (título, autor, URI, idioma, fechas, contacto, etc.), estadísticas de
 * términos (totales, candidatos, rechazados, relaciones jerárquicas y asociativas), tipos de notas,
 * enlaces a servicios (SPARQL, API) y la versión de TemaTres. También incluye secciones adicionales
 * como fuentes, vista global y nube de términos.
 *
 * @global array $CFG Configuración general del sistema. Contiene la versión en 'Version'.
 * @global array $LABEL__STATUS_VOCAB Array con las etiquetas para los diferentes estados del vocabulario.
 *
 * @return string HTML completo con el resumen del vocabulario, incluyendo tablas, estadísticas
 *                y elementos adicionales como fuentes, vista global y nube de términos.
 *
 * @uses ARRAYresumen() Obtiene el resumen de términos para el tesauro actual.
 * @uses do_fecha() Formatea una fecha en array con día, mes y año.
 * @uses ARRAYfetchValue() Obtiene valores de configuración desde la base de datos.
 * @uses HTMLSources4vocab() Genera el HTML de las fuentes del vocabulario.
 * @uses evalUserLevel() Evalúa el nivel de usuario para determinar visibilidad de la vista global.
 * @uses HTMLglobalView() Genera la vista global del vocabulario.
 * @uses HTMLcloudTerms() Genera la nube de términos.
 * @uses SQLcantNotas() Consulta SQL para obtener cantidad de notas por tipo.
 * @uses SQLcount() Cuenta términos para la nube.
 * @uses SQLTermDeep() Consulta SQL para términos profundos.
 *
 * @note Utiliza variables de sesión ($_SESSION) que contienen la configuración del vocabulario
 *       actual, incluyendo CFGTitulo, CFGAutor, CFGURL, CFGIdioma, CFGCreacion, CFGlastMod,
 *       CFGTipo, CFGKeywords, CFGCobertura, entre otros.
 * @note Las constantes utilizadas (LABEL_URI, LABEL_Contributor, LABEL_Idioma, etc.) deben
 *       estar definidas previamente en el sistema.
 */
function HTMLsummary()
{

    global $CFG,$LABEL__STATUS_VOCAB;

    $resumen=ARRAYresumen($_SESSION["id_tesa"], "G", "");
    $fecha_crea=do_fecha($_SESSION["CFGCreacion"]);
    $fecha_mod=do_fecha($_SESSION["CFGlastMod"]);
    $ARRAYmailContact=ARRAYfetchValue('CONTACT_MAIL');
    
    $arrayCurrentStatusVocab=getCurrentVocabStatus('STATUS_VOCAB_50');
    $styleCurrentStatusVocab=str_replace(array("STATUS_VOCAB_10","STATUS_VOCAB_20","STATUS_VOCAB_30","STATUS_VOCAB_40","STATUS_VOCAB_50"), array("DimGray","DarkGoldenrod","DarkCyan","Red","Black"),$arrayCurrentStatusVocab["code"]);

    
    $rows='<h1>'.$_SESSION["CFGTitulo"].' / '.$_SESSION["CFGAutor"].'</h1>' ;

    $rows.=' <div class="table-responsive">' ;
    $rows.='<table class="table"><tbody>' ;
    $rows.='<tr><th>'.mb_ucfirst(LABEL_StatusVocab).'</th><td><strong style="color:'.$styleCurrentStatusVocab.'">'.mb_ucfirst($arrayCurrentStatusVocab["label"]).'</strong> ('.substr(str_replace(" ","/",$arrayCurrentStatusVocab["dateMod"]),0,10).')</td></tr>' ;
    $rows.='<tr><th>'.mb_ucfirst(LABEL_URI).'</th><td>'.$_SESSION["CFGURL"].'</td></tr>' ;
    if ($_SESSION["CFGContributor"]) {
        $rows.='<tr><th>'.mb_ucfirst(LABEL_Contributor).'</th><td>'.$_SESSION["CFGContributor"].'</td></tr>' ;
    }
    
    $rows.='<tr><th>'.mb_ucfirst(LABEL_Idioma).'</th><td>'.$_SESSION["CFGIdioma"].'</td></tr>' ;
    $rows.='<tr><th>'.mb_ucfirst(LABEL_Fecha).'</th><td>'.$fecha_crea["dia"].'/'.$fecha_crea["mes"].'/'.$fecha_crea["ano"].'</td></tr>' ;
    $rows.='<tr><th>'.mb_ucfirst(LABEL_lastChangeDate).'</th><td>'.$fecha_mod["dia"].'/'.$fecha_mod["mes"].'/'.$fecha_mod["ano"].'</td></tr>' ;

    if (isset($ARRAYmailContact["value"])) {
        $rows.='<tr><th>'.mb_ucfirst(FORM_LABEL__contactMail).'</th><td>'.$ARRAYmailContact["value"].'</td></tr>' ;
    }


    $rows.='<tr><th>'.mb_ucfirst(LABEL_TipoLenguaje).'</th><td>'.mb_ucfirst($_SESSION["CFGTipo"]).'</td></tr>' ;
    $rows.='<tr><th>'.mb_ucfirst(LABEL_Keywords).'</th><td>'.$_SESSION["CFGKeywords"].'</td></tr>' ;
    $rows.='<tr><th>'.mb_ucfirst(LABEL_Cobertura).'</th><td>'.$_SESSION["CFGCobertura"].'</td></tr>' ;

    if ($_SESSION["CFGPublisher"]) {
        $rows.='<tr><th>'.mb_ucfirst(LABEL_Publisher).'</th><td>'.$_SESSION["CFGPublisher"].'</td></tr>' ;
    }
    if ($_SESSION["CFGRights"]) {
        $rows.='<tr><th>'.mb_ucfirst(LABEL_Rights).'</th><td>'.$_SESSION["CFGRights"].'</td></tr>' ;
    }
      
    if ($_SESSION["CFG_ARK_NAAN"]) {
        $rows.='<tr><th>NAAN</th><td>'.NAAN.'</td></tr>' ;
    }
      


    //terms stats
    $rows.='<tr><th>'.mb_ucfirst(LABEL_Terminos).'</th><td>'.$resumen["cant_aceptados"];

    $rows.=' <a class="btn btn-outline-secondary text-decoration-none btn-sm" href="'.URL_BASE.'index.php?s=n" title="'.mb_ucfirst(LABEL_showNewsTerm).'"> '.HTMLicon('fire').' '.mb_ucfirst(LABEL_showNewsTerm).'</a>' ;
    $rows.='<ul>' ;
    if ($_SESSION[$_SESSION["CFGURL"]]["CFG_VIEW_STATUS"]==1) {
        if ($resumen["cant_candidato"]>0) {
            $rows.='<li><a href="'.URL_BASE.'index.php?estado_id=12">'.mb_ucfirst(LABEL_Candidato).': '.$resumen["cant_candidato"].'</a></li>' ;
        }

        if ($resumen["cant_rechazado"]>0) {
            $rows.= '<li><a href="'.URL_BASE.'index.php?estado_id=14">'.mb_ucfirst(LABEL_Rechazado).': '.$resumen["cant_rechazado"].'</a></li>' ;
        }
    }
    
    $rows.='</ul>' ;
    $rows.='</td></tr>' ;
    $rows.='<tr><th>'.mb_ucfirst(LABEL_TerminosUP).'</th><td>'.$resumen["cant_up"].'</td></tr>' ;
    $rows.='<tr><th>'.mb_ucfirst(LABEL_rel_hierarchical).'</th><td>'.$resumen["cant_tg"].'</td></tr>' ;
    $rows.='<tr><th>'.mb_ucfirst(LABEL_rel_associative).'</th><td>'.$resumen["cant_rel"].'</td></tr>' ;

    //Evaluar si hay notas
    if (is_array($resumen["cant_notas"])) {
        $sqlNoteType=SQLcantNotas();
        while ($arraySummaryNotes=$sqlNoteType->FetchRow()) {
            if ($arraySummaryNotes["cant"]>0) {
                $note_type=(in_array($arraySummaryNotes["value_id"], array(8,9,10,11,15))) ? arrayReplace(array(8,9,10,11,15), array(LABEL_NA,LABEL_NH,LABEL_NB,LABEL_NP,LABEL_NC), $arraySummaryNotes["value_id"]) : $arraySummaryNotes["value"];
                $rows.='<tr><th>'.$note_type.'</th><td>'.$arraySummaryNotes["cant"].'</td></tr>' ;
            }
        };
    }

    if (CFG_ENABLE_SPARQL==1) {
        $rows.='<tr><th>'.mb_ucfirst(LABEL_SPARQLEndpoint).'</th><td><a href="'.$_SESSION["CFGURL"].'sparql.php" title="'.LABEL_SPARQLEndpoint.'">'.$_SESSION["CFGURL"].'sparql.php</a></td></tr>' ;
    }
    if (CFG_SIMPLE_WEB_SERVICE==1) {
        $rows.='<tr><th>API</th><td><a href="'.$_SESSION["CFGURL"].'services.php" title="API">'.$_SESSION["CFGURL"].'services.php</a></td></tr>' ;
    }

    $rows.='<tr><th>'.mb_ucfirst(LABEL_Version).'</th><td><a href="https://vocabularyserver.com/" title="TemaTres: vocabulary server">'.$CFG["Version"].'</a></td></tr>' ;
    $rows.='</tbody></table>' ;
    $rows.='</div> ' ;

    $rows.=HTMLSources4vocab();

    $rows.=((evalUserLevel($_SESSION[$_SESSION["CFGURL"]])>0) || ($CFG["PUBLISH_GLOBAL_SUMMARY"]==1)) ? HTMLglobalView($resumen) : '';

    $rows.=HTMLcloudTerms(SQLcount(SQLTermDeep()), 30);

    return $rows;
};




/**
 * Extract note content about one type of notes for given array term metadata
 *
 * @param array  $metadata  term metadata  
 * @param string $note_type type note  
 * @param string $format    output format  
 * @param string $editFlag  flag to enable/disable edit
 * 
 * @return return html content
 */
function extractNoteTypeConent($metadata, $note_type, $format = "txt", $editFlag = 0)
{

    if (!is_array($metadata["notas"])) {
        return;
    }

    $note_text='';
    
    foreach ($metadata["notas"] as $notes) {
        if ($notes["tipoNota"]==$note_type) {
            $note_text.=($format=='txt') ? html2txt($notes["nota"]) : $notes["nota"];

            if ($editFlag==1) {
                $note_text.='<div class="text-end"><a role="button" class="btn btn-primary btn-xs" href="'.URL_BASE.'index.php?editNota='.$notes["id"].'&amp;taskterm=editNote&amp;tema='.$metadata["idTema"].'">'.mb_ucfirst(LABEL_EditarNota).'</a>' ;
                $note_text.=' <a role="button" class="btn btn-danger btn-xs" href="'.URL_BASE.'index.php?tema='.$notes["idTema"].'&amp;idTema='.$metadata["idTema"].'&amp;idNota='.$notes["id"].'&amp;taskNota=rem" name="eliminarNota" title="'.LABEL_EliminarNota.'"/>'.mb_ucfirst(LABEL_EliminarNota).'</a></div>' ;
            };
        }
    }
    return $note_text;
}


/**
 * Bootstrap class that hides the relation abbreviations (BT, NT, RT, UF) from visitors when the setting SHOW_REL_ACRONYMS is off.
 * Editors always see them: they are used to change the sub-type of a relation.
 */
function HTMLclassHiddenAcronym()
{
    global $CFG;

    return ((evalUserLevel($_SESSION[$_SESSION["CFGURL"]])==0) && (isset($CFG["SHOW_REL_ACRONYMS"])) && ($CFG["SHOW_REL_ACRONYMS"]==0)) ? ' d-none' : '';
}

/**HTML button to copy the value string for valid term */
function HTMLcopyClick($targt_div, $array_flags)
{
    if (evalUserLevel($_SESSION[$_SESSION["CFGURL"]])>0) {
        return;
    }
    
    if (($array_flags["isMetaTerm"]==1) || ($array_flags["isValidTerm"]==0) || ($array_flags["copy_click"]==0)) {
        return;
    }

    return '<button class="btn btn-sm btn-outline-secondary copy-clipboard p-1 lh-1" data-clipboard-action="copy" data-clipboard-target="#'.$targt_div.'" alt="'.mb_ucfirst(LABEL_copy_click).'" title="'.mb_ucfirst(LABEL_copy_click).'">'.HTMLicon('copy').'</button>' ;
}



/**Cloud terms  */
function HTMLcloudTerms($level, $limit, $term_id = 0)
{


    if ($level<2) {
        return false;
    }
      
    $sql=SQLprotoTerms($level, $limit, $term_id);

    if (SQLcount($sql)>2) {
        $rows='<div class="contag" id="tagcloud">' ;
        $rows.='<h3>'.mb_ucfirst(LABEL_prototypeTerms).'</h3>' ;
        while ($array_tag=$sql->FetchRow()) {
            $rows.='<a href="'.URL_BASE.'index.php?tema='.$array_tag["tema_id"].'" role="button" title="'.mb_ucfirst(LABEL_Detalle).' '.$array_tag["tema"].'" rel="'.$array_tag["cant_nt"].'">'.$array_tag["tema"].'</a>' ;
        }
        $rows.='</div>' ;
    } else {
        return false;
    }

    return $rows;
}

/**Stats about terms distribution in the tree */
function HTMLglobalView($arraydata = array())
{
    global $CFG;
    $resumen=$arraydata;
    $rows='';
    $options='var options = {
				  labelInterpolationFnc: function(value) {return value[0]},
				  donut: true,
				  chartPadding: 30,
				  donutWidth: 150,
				  donutSolid: true,				  
				  startAngle: 270,
				  total: 200 		      
				};' ;

    $options_responsible='	var responsiveOptions = [
				  ["screen and (min-width: 640px)", {
				    chartPadding: 30,
				    labelOffset: 100,
				    labelDirection: "explode",
				  	labelOffset: 50,
				    labelInterpolationFnc: function(value) {
				      return value;
				    }

				  }],
				  ["screen and (min-width: 1024px)", {
				    labelOffset: 100,
				    labelDirection: "implode",
				  }]
				];' ;

    
    $rowsHTML='<hr/><div id="global_view"><h2>'.mb_ucfirst(LABEL_globalOrganization).'</h2>' ;


    if (($_SESSION[$_SESSION["CFGURL"]]["_SHOW_TREE"]==1) && (SQLcount($sql = SQLTermDeep())>1)) {
        $rowsHTML.='<div><h3>'.mb_ucfirst(LABEL_termsXdeepLevel).'</h3>' ;
        $rowsHTML.='<div class="ct-chart" id="ct-deep"></div>' ;
        $rowsHTML.='</div>' ;

        $terms=ARRAYcantTerms4Thes(1);
        while ($array=$sql->FetchRow()) {
            $labels[]=$array["tdeep"].' ' ;
            $series[]=$array["cant"];
        };
          
              $label=implode(',', $labels);
              $serie=implode(',', $series);
        
        $rows='<script>' ;
            
        $rows.='new Chartist.Line("#ct-deep", {
                  labels: ['.$label.'],series: [ ['.$serie.']]
                }, {
                  low: 0,
                  fullWidth: true,
                  showArea: true,
                  chartPadding: {bottom: 40,top: 20,left:20},
                  plugins: [
            Chartist.plugins.ctAxisTitle({
              axisX: {
                axisTitle: "'.mb_ucfirst(LABEL_deepLevel).'",
                axisClass: "ct-axis-title",
                offset: {
                  x: 0,
                  y: 50
                },
                textAnchor: "middle"
              },
              axisY: {
                axisTitle: "'.mb_ucfirst(LABEL_cantTerms).'",
                axisClass: "ct-axis-title",
                offset: {
                  x: 0,
                  y: 0
                },
                textAnchor: "middle",
                flipTitle: false
              }
            })
          ]
        });' ;
        $rows.='</script>' ;

    };

    $total_lexical_values=($resumen["cant_aceptados"]+$resumen["cant_up"]);
    $total_logic_values=($resumen["cant_tg"]+$resumen["cant_rel"]);
   
    /* comienzo relaciones jerárquicas y RT */
    if ($resumen["cant_tg"]>0 && $resumen["cant_rel"]>0) {
        $cant_BT=round(100*($resumen["cant_tg"]/$total_logic_values), 2);
        $cant_RT=round(100*($resumen["cant_rel"]/$total_logic_values), 2);

        $data_logic='var data = {
                  labels: ["'.mb_ucfirst(LABEL_rel_hierarchical).' ('.$cant_BT.'%)","'.mb_ucfirst(LABEL_rel_associative).' ('.$cant_RT.'%)"],
                  series: ['.$cant_BT.','.$cant_RT.']
                };' ;

        $rowsHTML.='<div class="ct-chart"><h3>'.mb_ucfirst(LABEL_rel_hierarchical).' / '.mb_ucfirst(LABEL_rel_associative).'</h3>' ;
        $rowsHTML.='    <div id="ct-logic"></div>' ;
        $rowsHTML.=HTMLtermsXcluster(3);                
        $rowsHTML.=HTMLtermsXcluster(2);                
        $rowsHTML.='</div>' ;

        $rows.='<script>'.$data_logic.$options.$options_responsible;
        
        $rows.='Chartist.Pie("#ct-logic", data, options, responsiveOptions);' ;
        $rows.='</script>';
    }/* fin relaciones jerárquicas y RT */

    /* comienzo relaciones UF */
    if ($total_lexical_values!=$resumen["cant_aceptados"]) {
        $cant_pref=round(100*($resumen["cant_aceptados"]/$total_lexical_values), 2);
        $cant_alt=round(100*($resumen["cant_up"]/$total_lexical_values), 2);

        $data_lexical='var data = {
	        	  labels: ["'.mb_ucfirst(LABEL_preferedTerms).' ('.$cant_pref.'%)","'.mb_ucfirst(LABEL_altTerms).' ('.$cant_alt.'%)"],
	        	  series: ['.$cant_pref.','.$cant_alt.']
					};' ;

        $rowsHTML.='<div><h3>'.mb_ucfirst(LABEL_preferedTerms).' / '.mb_ucfirst(LABEL_altTerms).'</h3>' ;
        $rowsHTML.=' <div  class="ct-chart" id="ct-lexical"></div>' ;        
        $rowsHTML.=HTMLtermsXcluster(4);        
        $rowsHTML.='</div>' ;

      
        $rows.='<script>'.$data_lexical.$options.$options_responsible;
        $rows.='Chartist.Pie("#ct-lexical", data, options, responsiveOptions);' ;
        $rows.='</script>' ;
    }/* fin relaciones UF */

 
    return $rowsHTML.$rows;
}


function HTMLsource4note($note_id)
{
    
    $array=ARRAYsource4note($note_id);

    if (!$array) {
        return ;
    }

    $src_link=(strlen($array['src_url'])>5) ? ' <a href="'.$array['src_url'].'" target="_blank" title="'.mb_ucfirst(LABEL_Detalle).' '.$array["src_alias"].'">'.$array['src_url'].'</a>' : '' ;

    $rows='<div class="src4note">' ;
    $rows.=mb_ucfirst(LABEL_src_note).': <a data-bs-toggle="collapse" href="#src4note'.$note_id.'_'.$array["src_id"].'" href="#">'.$array["src_alias"].'</a>' ;
    $rows.='	<p class="collapse" id="src4note'.$note_id.'_'.$array["src_id"].'">'.$array["src_note"].$src_link.'</p>' ;
    $rows.='</div>' ;
    return $rows;
}

/**source data for note in plain format */
function TXTsource4note($note_id)
{
    $array=ARRAYsource4note($note_id);
    if (!$array) {
        return ;
    }
    return mb_ucfirst(LABEL_src_note).': ['.$array["src_alias"].'] '.$array["src_note"].' '.$array['src_url'];
}


function HTMLSources4vocab()
{

    $sql=SQLlistSources(0);

    if(SQLcount($sql)==0) return;

    $rows='<div id="source_list">' ;
    $rows.='<h2>'.mb_ucfirst(LABEL_sources4vocab).' </h2>' ;
    
    $rows.='<ul> ' ;
    while ($array=$sql->FetchRow()) {
        $src_link=(strlen($array['src_url'])>5) ? ' <a href="'.$array['src_url'].'" target="_blank" title="'.mb_ucfirst(LABEL_Detalle).' '.$array["src_alias"].'">'.$array['src_url'].'</a>' : '' ;
        if ($array["src_cant"]>0) {
            $rows.=  '<li>[<a href="index.php?src_id='.$array["src_id"].'" title="'.$array["src_alias"].': '.$array["src_cant"].' '.mb_ucfirst(LABEL_Terminos).'"> '.$array["src_alias"].'</a>] '.$array["src_note"].' '.$src_link.'</li>' ;
        } else {
            $rows.=  '<li>['.$array["src_alias"].'] '.$array["src_note"].' '.$src_link.'</li>' ;
        }
    }
    $rows.='</ul>' ;
    $rows.='</div><br>' ; //end div
    return $rows;
}


function HTMLterms4source($src_id)
{

    $sql=SQLterms4src($src_id);

    $ARRAYsrc=ARRAYsource($src_id);


    $rows='<ol class="breadcrumb">' ;
    $rows.='<li><a title="'.MENU_Inicio.'" href="'.URL_BASE.'index.php">'.mb_ucfirst(MENU_Inicio).'</a></li>' ;
    $rows.='<li><a title="'.LABEL_sources4vocab.'" href="'.URL_BASE.'sobre.php#source_list">'.mb_ucfirst(LABEL_sources4vocab).'</a></li>' ;
    $rows.='<li class="active"><em>'.$ARRAYsrc["src_note"].'</em>: <strong>'.SQLcount($sql).' '.LABEL_Terminos.'</strong></li>' ;
    $rows.='</ol>' ;

    $rows.='<div id="src_list"><ul>' ;
    
    while ($array= $sql->FetchRow()) {
        $rows.= '<li>'.HTMLlinkTerm(array("tema_id"=>$array["tema_id"],"tema"=>$array["tema"])).'</li>' ;
    };
    $rows.='   </ul>' ;
    $rows.='</div>' ;

    return $rows;
}


/** 
 * Print data about term clusters for each type of terminological relation
 * 
 * @param int $type_rel_id Type relation. Can be 3=BT, 2=RT, 4=UF
 * 
 * @return int
 */
function HTMLtermsXcluster($t_relacion){

   $sql=SQLtermsXcluster($t_relacion);

   if(SQLcount($sql)<10) return false;

   $num_values=array();
   while ($array=$sql->FetchRow()) {
        $num_values[]=$array["cant"];
   };

    $values=array_count_values($num_values);


    $label='';
    $serie='';
    foreach ($values as $key => $value) {
       $label.= $key. ',';
       $serie.= $value.',' ;
       //$array_data[]=array($key=>$value);
    };

    switch ($t_relacion) {
        case '4'://UF
            $label_title=LABEL_TerminosUP;
            $label_y=LABEL_Terminos;
            $label_x=LABEL_TerminosUP;
            break;
        case '3'://BT
            $label_title=LABEL_narrowerTerms;
            $label_y=LABEL_Terminos;
            $label_x=LABEL_narrowerTerms;
            break;
        case '2'://RT
            $label_title=LABEL_relatedTerms;
            $label_y=LABEL_Terminos;
            $label_x=LABEL_relatedTerms;
            break;
        
        default:

            break;
    }

   $rows='<script>' ;
   $rows.='new Chartist.Line("#ct-'.$t_relacion.'", { labels:['.$label.'],series:
    [ ['.$serie.']] }, { low: 10, fullWidth: true, showArea: true,
    chartPadding: {bottom: 10,top: 20,left:80}, plugins:
    [ Chartist.plugins.ctAxisTitle({ axisX: { axisTitle: "'.mb_ucfirst
    ($label_x).'", axisClass: "ct-axis-title", offset: { x:
    10, y: 30 }, textAnchor: "middle" }, axisY:
    { axisTitle: "'.mb_ucfirst($label_y).'",
    axisClass: "ct-axis-title", offset: { x: 0, y: -10 },
    textAnchor: "middle", flipTitle: false } }) ] });' ;
    //$rows.='</script>' ;

    $values_log=calculateLogScale($values); 
    $label_log='';
    $serie_log='';

    foreach ($values_log as $key => $value) {
       $label_log.= $key. ',';
       $serie_log.= $value.',' ;
       //$array_data[]=array($key=>$value);
    };

   $rows.='new Chartist.Line("#ct_log-'.$t_relacion.'", { labels:['.$label_log.'],series:
    [ ['.$serie_log.']] }, { low: 10, fullWidth: true, showArea: false,
    chartPadding: {bottom: 10,top: 20,left:80}  });' ;
    $rows.='</script>' ;

    $rowsHTML='<div id="collapse_t'.$t_relacion.'"><h4>'.mb_ucfirst($label_title).': '.LABEL_hubs.'</h4>' ;
    $rowsHTML.='<legend class="h5">'.mb_ucfirst(LABEL_clusteringCoefficient).': '.round(clusteringCoefficient($values),3).'</legend>' ;
    $rowsHTML.='<div class="ct-chart ct-hubs" id="ct-'.$t_relacion.'"></div>' ;
    $rowsHTML.='<legend class="h5">'.mb_ucfirst($label_title).': '.LABEL_logScale.'</legend>' ;
    $rowsHTML.='<div class="ct-chart ct-hubs" id="ct_log-'.$t_relacion.'"></div>' ;

    $rowsHTML.='</div><hr>' ;

    return $rowsHTML.$rows;
}


function HTMLfooter($params=array()){

$rows='<div id="footer" class="footer bg-light border-top mt-auto py-3">';

$rows.=(strlen($params["letra"])==0) ? HTMLlistaAlfabeticaUnica() :'';
$rows.='<div class="container">';
$rows.='    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pt-3">
      <div class="d-flex flex-wrap align-items-center gap-2">';
if (CFG_ENABLE_SPARQL==1) {
$rows.=     '<a class="btn btn-outline-dark text-decoration-none" href="'.URL_BASE.'sparql.php" title="'.LABEL_SPARQLEndpoint.'" target="_blank" rel="noopener noreferrer" >'.LABEL_SPARQLEndpoint.'</a>';
    }
if (CFG_SIMPLE_WEB_SERVICE==1) {
$rows.= '  <a class="btn btn-outline-dark text-decoration-none" href="'.URL_BASE.'services.php" title="API" target="_blank" rel="noopener noreferrer">'.HTMLicon('share').' API</a>';
    }

 $rows.= '  <a class="btn btn-outline-dark text-decoration-none" href="'.URL_BASE.'xml.php?schema=rss" target="_blank" rel="noopener noreferrer" title="RSS">'.HTMLicon('rss').' RSS</a>';
$rows.= '  <a class="btn btn-outline-dark text-decoration-none" href="'.URL_BASE.'index.php?s=n" title="'.mb_ucfirst(LABEL_showNewsTerm).'">'.HTMLicon('fire').' '.mb_ucfirst(LABEL_showNewsTerm).'</a>';
$rows.='</div>';
$rows.=doMenuLang(array2value("tema_id",$metadata["arraydata"]));
$rows.='    </div>
          
 </div>
</div>';

return $rows;
}




/* "+" link next to a relation heading on the term page, to the same form as the menu item */
function HTMLlinkAddRelation($task, $label, $tema_id)
{
    return ' <a class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center"
     title="'.mb_ucfirst(LABEL_Agregar.' '.$label).'" aria-label="'.mb_ucfirst(LABEL_Agregar.' '.$label).'" href="'.URL_BASE.'index.php?taskterm='.$task.'&amp;tema='.$tema_id.'">
      <svg xmlns="http://www.w3.org/2000/svg" width="0.85em" height="0.85em"
       fill="currentColor" viewBox="0 0 16 16" aria-hidden="true"
       style="vertical-align:-.125em">
    <path d="M8 4a.5.5 0 0 1 .5.5v3h3a.5.5 0 0 1 0 1h-3v3a.5.5 0 0 1-1 0v-3h-3a.5.5 0 0 1 0-1h3v-3A.5.5 0 0 1 8 4"/>
  </svg>
  </a>';
}

/* 
* Term menu options for editors and admins
*/
function HTMLtermMenuBT5($array_tema, $relacionesTermino)
{
    global $CFG;
    $isValidTerm=isValidTerm($array_tema["tema_id"]);
    $link_estado='';

   // PERMITIR O NO POLIJERARQUIAS//
    if (( ($relacionesTermino["cantTG"]==0) || ($_SESSION["CFGPolijerarquia"]=='1') )
        && ($array_tema["estado_id"]=='13')
        && ($isValidTerm)
    ) {
        $link_subordinar='<li><a class="dropdown-item" title="'.MENU_AgregarTG.'" href="'.URL_BASE.'index.php?taskterm=addBT&amp;tema='.$array_tema["idTema"].'"> '.$CFG["REL_SYMBOLS"]["BT"].' '.mb_ucfirst(MENU_AgregarTG).'</a></li>' ;
    } else {
        $link_subordinar='';
    }

$row='<div class="d-flex flex-wrap align-items-center gap-2 my-3" role="toolbar" aria-label="'.mb_ucfirst(LABEL_Opciones).'">';

    $row.='  <!-- Agregar -->
  <div class="dropdown">
    <button class="btn btn-primary btn-sm dropdown-toggle" type="button"
            id="dd-agregar" data-bs-toggle="dropdown" aria-expanded="false">
      + '.mb_ucfirst(LABEL_Agregar).'
    </button>';
    $row.='<ul class="dropdown-menu" aria-labelledby="dd-agregar">' ;

    $row.='<li><a class="dropdown-item" title="'.mb_ucfirst(LABEL_nota).'" href="'.URL_BASE.'index.php?taskterm=editNote&amp;note_id=?&amp;editNota=?&amp;tema='.$array_tema["idTema"].'"> '.$CFG["REL_SYMBOLS"]["NOTE"].' '.mb_ucfirst(LABEL_nota).'</a></li>' ;

    $row.='<li><hr class="dropdown-divider"></li>' ;
    //solo acepta relaciones si el término esta aceptado
    if (($array_tema["estado_id"]=='13') && ($isValidTerm)) {
        //link agregar un UP
        $row.='     <li><a class="dropdown-item" title="'.MENU_AgregarUP.'" href="'.URL_BASE.'index.php?taskterm=addUF&amp;tema='.$array_tema["idTema"].'"> '.$CFG["REL_SYMBOLS"]["UF"].' '.mb_ucfirst(MENU_AgregarUP).'</a></li>' ;

        //link agregar un TE
        $row.='     <li><a class="dropdown-item" title="'.MENU_AgregarTE.'" href="'.URL_BASE.'index.php?taskterm=addNT&amp;tema='.$array_tema["idTema"].'"> '.$CFG["REL_SYMBOLS"]["NT"].' '.mb_ucfirst(MENU_AgregarTE).'</a></li>' ;

        //link agregar un TR
        $row.='     <li><a class="dropdown-item" title="'.MENU_AgregarTR.'" href="'.URL_BASE.'index.php?taskterm=addRTnw&amp;tema='.$array_tema["idTema"].'">  '.$CFG["REL_SYMBOLS"]["RT"].' '.mb_ucfirst(MENU_AgregarTR).'</a></li>' ;

        $row.='<li><hr class="dropdown-divider"></li>' ;

        $row.='     <li><a class="dropdown-item" title="'.LABEL__getForRecomendation.'" href="'.URL_BASE.'index.php?taskterm=findSuggestionTargetTerm&amp;tema='.$array_tema["idTema"].'">'.mb_ucfirst(LABEL__getForRecomendation).'</a></li>' ;

        $row.='     <li><a class="dropdown-item" title="'.mb_ucfirst(LABEL__getForRecomendationWiki).'" href="'.URL_BASE.'index.php?taskterm=getWikidataRelTerm&amp;tema='.$array_tema["idTema"].'">'.mb_ucfirst(LABEL__getForRecomendationWiki).'</a></li>' ;
     };//fin del if estado

        $row.=' </ul>' ;
        $row.='</div>' ;

$row.='  <!-- Opciones -->
  <div class="dropdown"><button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button"
            id="dd-opciones" data-bs-toggle="dropdown" aria-expanded="false">'.mb_ucfirst(LABEL_Opciones).'
    </button>' ;
    $row.='    <ul class="dropdown-menu" aria-labelledby="dd-opciones">' ;

    if (($relacionesTermino["cantNT"]+$relacionesTermino["cantUF"])==0) {
        //no have relations
        if (($relacionesTermino["cantTotal"])=='0') {
            /**
            Change status term
             */
            $link_estado='<li class="dropdown-submenu"><a href="#" class="dropdown-item" tabindex="0">'.mb_ucfirst(LABEL_CambiarEstado).'</a><ul class="dropdown-menu" id="menu_estado">' ;
            switch ($array_tema["estado_id"]) {
                case '12':
                    //Candidato / candidate => aceptado
                    $link_estado.='<li><a class="dropdown-item" title="'.LABEL_AceptarTermino.'" href="'.URL_BASE.'index.php?tema='.$array_tema["idTema"].'&amp;estado_id=13">'.mb_ucfirst(LABEL_AceptarTermino).'</a></li>' ;
                    //Candidato / candidate => rechazado
                    $link_estado.='<li><a class="dropdown-item" title="'.LABEL_RechazarTermino.'" href="'.URL_BASE.'index.php?tema='.$array_tema["idTema"].'&amp;estado_id=14">'.mb_ucfirst(LABEL_RechazarTermino).'</a></li>' ;
                    break;

                case '13':
                    //Aceptado / Acepted=> Rechazado
                    $link_estado.='<li><a class="dropdown-item" title="'.LABEL_RechazarTermino.'" href="'.URL_BASE.'index.php?tema='.$array_tema["idTema"].'&amp;estado_id=14">'.mb_ucfirst(LABEL_RechazarTermino).'</a></li>' ;
                    break;

                case '14':
                      //Rechazado / Rejected=> Candidato
                      $link_estado.='<li><a class="dropdown-item" title="'.LABEL_CandidatearTermino.'" href="'.URL_BASE.'index.php?tema='.$array_tema["idTema"].'&amp;estado_id=12">'.mb_ucfirst(LABEL_CandidatearTermino).'</a></li>' ;
                    break;
            }
            $link_estado.='</ul></li>' ;
        }
    }
   

    $row.='      <li><a class="dropdown-item" title="'.MENU_EditT.'" href="'.URL_BASE.'index.php?taskterm=editTerm&amp;tema='.$array_tema["idTema"].'">'.mb_ucfirst(MENU_EditT).'</a></li>' ;

    $row.=$link_subordinar;

    $row.=$link_estado;

    if ($isValidTerm) {
        if ($array_tema["isMetaTerm"]==1) {
            $label_task_meta_term=LABEL_turnOffMetaTerm;
            $task_meta_term=0;
        } else {
            $label_task_meta_term=LABEL_turnOnMetaTerm;
            $task_meta_term=1;
        }

        $row.='<li><a class="dropdown-item" title="'.$label_task_meta_term.'" href="'.URL_BASE.'index.php?taskterm=metaTerm&amp;mt_status='.$task_meta_term.'&amp;tema='.$array_tema["idTema"].'">'.mb_ucfirst($label_task_meta_term).'</a></li>' ;
    }


    $row.='<li><a class="dropdown-item text-danger" title="'.LABEL_EliminarTE.'" href="javascript:expandLink(\'borrart\')">'.mb_ucfirst(LABEL_EliminarTE).'</a></li>' ;
    $row.='</ul>' ;

    $row.='</div><!-- end menu -->' ;
    if (($array_tema["estado_id"]=='13') && ($isValidTerm)) {

        $row.='<!-- Relaciones entre vocabs -->
        <div class="dropdown">
        <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button"
                id="dd-rel" data-bs-toggle="dropdown" aria-expanded="false"
                title="'.mb_ucfirst(LABEL_relbetweenVocabularies).'">'.mb_ucfirst(LABEL_relbetweenVocabularies).'
        </button>';

        $row.='<ul class="dropdown-menu" aria-labelledby="dd-rel">' ;

        $row.='<li><a class="dropdown-item" title="'.LABEL_URI2term.'" href="'.URL_BASE.'index.php?taskterm=addURI&amp;tema='.$array_tema["idTema"].'">'.mb_ucfirst(LABEL_URI2term).'</a></li>' ;

        //link agregar un EQ
        $row.='     <li><a class="dropdown-item" title="'.LABEL_vocabulario_referencia.'" href="'.URL_BASE.'index.php?taskterm=addEQ&amp;tema='.$array_tema["idTema"].'">'.mb_ucfirst(LABEL_vocabulario_referencia).'</a></li>' ;
        //link agregar un término externo vía web services
        $row.='     <li><a class="dropdown-item" title="'.LABEL_relacion_vocabularioWebService.'" href="'.URL_BASE.'index.php?taskterm=findTargetTerm&amp;tema='.$array_tema["idTema"].'">'.mb_ucfirst(LABEL_vocabulario_referenciaWS).'</a></li>' ;
        $row.='</ul>' ;
        $row.='</div>' ;
    };

    //Is admin and have descendant terms
    if ((evalUserLevel($_SESSION[$_SESSION["CFGURL"]])==1) && ($relacionesTermino["cantNT"]>0)) {

      $row.='<!-- export -->
      <div class="dropdown">
        <button class="btn btn-info btn-sm dropdown-toggle" type="button"
                id="dd-export" data-bs-toggle="dropdown" aria-expanded="false"
                title="'.mb_ucfirst(LABEL_export).'">'.mb_ucfirst(LABEL_export).' '.HTMLicon('download').'
        </button>';

        $row.='<ul class="dropdown-menu" aria-labelledby="dd-export">' ;
        $row.='        <li><a class="dropdown-item" target="_blank" title="'.MENU_ListaAbc.'"  href="'.URL_BASE.'xml.php?dis=termAlpha&amp;term_id='.$array_tema["idTema"].'">'.HTMLicon('list').' '.mb_ucfirst(MENU_ListaAbc).'</a></li>' ;
        $row.='<li><a class="dropdown-item" target="_blank" title="'.mb_ucfirst(MENU_ListaSis).'"  href="'.URL_BASE.'xml.php?dis=termTree&amp;term_id='.$array_tema["idTema"].'">'.HTMLicon('tree').' '.mb_ucfirst(MENU_ListaSis).'</a></li>' ;
        $row.='</ul>' ;
        $row.='</div>' ;
    }

    $row.='</div>' ;


    return $row;
};



/* Term menu options for colaborators
**/
function HTMLtermMenuBT54Colab($array_tema, $relacionesTermino)
{

    global $CFG;

    $isValidTerm=isValidTerm($array_tema["tema_id"]);

    $row='<div class="d-flex flex-wrap gap-2 my-3" role="toolbar" aria-label="'.mb_ucfirst(LABEL_Opciones).'">';
    $row.='  <!-- Opciones --><div class="dropdown"><button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" id="dd-opciones" data-bs-toggle="dropdown" aria-expanded="false">'.mb_ucfirst(LABEL_Opciones).'
    </button>' ;
    $row.='    <ul class="dropdown-menu" aria-labelledby="dd-opciones">' ;

    $row.='      <li><a class="dropdown-item" title="'.MENU_EditT.'" href="'.URL_BASE.'index.php?taskterm=editTerm&amp;tema='.$array_tema["idTema"].'">'.mb_ucfirst(MENU_EditT).'</a></li>' ;

    if ($isValidTerm) {
        if ($array_tema["isMetaTerm"]==1) {
            $label_task_meta_term=LABEL_turnOffMetaTerm;
            $task_meta_term=0;
        } else {
            $label_task_meta_term=LABEL_turnOnMetaTerm;
            $task_meta_term=1;
        }

        $row.='<li><a class="dropdown-item" title="'.$label_task_meta_term.'" href="'.URL_BASE.'index.php?taskterm=metaTerm&amp;mt_status='.$task_meta_term.'&amp;tema='.$array_tema["idTema"].'">'.mb_ucfirst($label_task_meta_term).'</a></li>' ;
    }


    $row.='<li><a class="dropdown-item text-danger" title="'.LABEL_EliminarTE.'" href="javascript:expandLink(\'borrart\')">'.mb_ucfirst(LABEL_EliminarTE).'</a></li>' ;
    $row.='</ul>' ;

    $row.='</div><!-- end menu -->' ;

    $row.='<!-- Agregar --><div class="dropdown">
    <button class="btn btn-primary btn-sm dropdown-toggle" title="'.mb_ucfirst(LABEL_Agregar).'" type="button"
            id="dd-agregar" data-bs-toggle="dropdown" aria-expanded="false">
      + '.mb_ucfirst(LABEL_Agregar).'
    </button>' ;
    $row.='<ul class="dropdown-menu" aria-labelledby="dd-agregar">';
    $row.='<li><a class="dropdown-item" title="'.mb_ucfirst(LABEL_nota).'" href="'.URL_BASE.'index.php?taskterm=editNote&amp;note_id=?&amp;editNota=?&amp;tema='.$array_tema["idTema"].'"> '.$CFG["REL_SYMBOLS"]["NOTE"].' '.mb_ucfirst(LABEL_nota).'</a></li>' ;
    $row.='</ul>' ;

    $row.=' </div>' ;
    $row.='</div>' ;

    return $row;
};
