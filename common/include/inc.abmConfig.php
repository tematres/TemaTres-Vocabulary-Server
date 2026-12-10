<?php
if ((stristr($_SERVER['REQUEST_URI'], "session.php") ) || ( !defined('T3_ABSPATH') )) {
    die("no access");
}
// TemaTres : aplicación para la gestión de lenguajes documentales #       #
//
// Copyright (C) 2004-2008 Diego Ferreyra tematres@r020.com.ar
// Distribuido bajo Licencia GNU Public License, versión 2 (de junio de 1.991) Free Software Foundation
//
//
//

// Preparado de datos para el formulario ///
$arrayLang=array();
foreach ($CFG["ISO639-1"] as $langs) {
    array_push($arrayLang, "$langs[0]#$langs[1]");
};

if ($_GET["vocabulario_id"]>0) {
    $sql_vocabulario=SQLdatosVocabulario($_GET["vocabulario_id"]);
    $array_vocabulario=$sql_vocabulario->FetchRow();
    $fecha_crea=do_fecha($array_vocabulario["cuando"]);
} else {
    $array_vocabulario["vocabulario_id"]='NEW';
}

if ($array_vocabulario["vocabulario_id"]==1) {
    $titulo_formulario=LABEL_vocabulario_principal;

    $ARRAYfetchValues=ARRAYfetchValues('METADATA');    
    $arrayCurrentStatusVocab=getCurrentVocabStatus("STATUS_VOCAB_50");

} else {
    $titulo_formulario=LABEL_vocabulario_referencia;
}
$array_ano=do_intervalDate("1998", date("Y"), FORM_LABEL_FechaAno);
$array_dia=do_intervalDate("1", "31", FORM_LABEL_FechaDia);
$array_mes=do_intervalDate("1", "12", FORM_LABEL_FechaMes);
$array_kos_types=array(KOS_categorization_scheme.'#'.KOS_categorization_scheme,KOS_classification_scheme.'#'.KOS_classification_scheme,KOS_dictionary.'#'.KOS_dictionary,KOS_gazetteer.'#'.KOS_gazetteer,KOS_glossary.'#'.KOS_glossary,KOS_list.'#'.KOS_list,KOS_name_authority_list.'#'.KOS_name_authority_list,KOS_ontology.'#'.KOS_ontology,KOS_semantic_network.'#'.KOS_semantic_network,KOS_subject_heading_scheme.'#'.KOS_subject_heading_scheme,KOS_taxonomy.'#'.KOS_taxonomy,KOS_terminology.'#'.KOS_terminology,KOS_thesaurus.'#'.KOS_thesaurus);

$rows='<form role="form" id="config-vocab" name="abm_config"  data-toggle="validator" action="admin.php" method="post">';
$rows.='	<div class="row">
	<div class="col-md-12">
	<legend><a href="admin.php" title="'.mb_ucfirst(LABEL_lcConfig).' '.$titulo_formulario.'">'.mb_ucfirst(LABEL_lcConfig).'</a> &middot;  '.mb_ucfirst($titulo_formulario).'</legend>
	</div>
	<!-- panel  -->
	    <div class="col-xl-7">
	<h4>'.mb_ucfirst(LABEL_lcConfig).'</h4>
	        <div class="card">
	            <div class="card-body">';

    $rows.='<div class="row mb-3">
	           <label for="'.FORM_LABEL_Titulo.'" class="col-md-3 col-form-label">'.mb_ucfirst(LABEL_Titulo).'</label>
	                    <div class="col-md-9">
	                        <input type="text"
		 class="form-control" required
		id="'.FORM_LABEL_Titulo.'"
		placeholder="'.LABEL_Titulo.'"
		name="'.FORM_LABEL_Titulo.'"
		value="'.$array_vocabulario["titulo"].'">
	                    </div>
	         </div>';


    $rows.='<div class="row mb-3">
	           <label for="'.FORM_LABEL_Autor.'" class="col-md-3 col-form-label">'.mb_ucfirst(LABEL_Autor).'</label>
	                    <div class="col-md-9">
	                       <input type="text"
		 class="form-control" required
		id="'.FORM_LABEL_Autor.'"
		placeholder="'.LABEL_Autor.'"
		name="'.FORM_LABEL_Autor.'"
		value="'.$array_vocabulario["autor"].'">
	                    </div>
	         </div>';

    $rows.='<div class="row mb-3">
	           <label for="'.FORM_LABEL_Idioma.'" class="col-md-3 col-form-label">'.mb_ucfirst(LABEL_Idioma).'</label>
	                    <div class="col-md-9">
		<select id="'.FORM_LABEL_Idioma.'" name="'.FORM_LABEL_Idioma.'">
		<optgroup label="'.LABEL_Idioma.'">
		'.doSelectForm($arrayLang, $array_vocabulario["idioma"]).'
		</optgroup>
		</select>
	                    </div>
	         </div>';

    $rows.='<div class="row mb-3">
	           <label for="cobertura" class="col-md-3 col-form-label">'.mb_ucfirst(LABEL_Cobertura).'</label>
	                    <div class="col-md-9">
			<textarea class="form-control"
			type="text"
			rows="3"
			name="'.FORM_LABEL_Cobertura.'"
			id="cobertura">'.$array_vocabulario["cobertura"].'</textarea>
	                    </div>
	         </div>';


    //is main vocab
if ($array_vocabulario["vocabulario_id"]==1) {
    $ARRAYcontactMail=ARRAYfetchValue('CONTACT_MAIL');

    $rows.='<div class="row mb-3">
	           <label for="'.FORM_LABEL_FechaDia.'" class="col-md-3 col-form-label">'.mb_ucfirst(LABEL_Fecha).'</label>
	                    <div class="col-md-9">
		<select id="'.FORM_LABEL_FechaDia.'" name="'.FORM_LABEL_FechaDia.'">
		<optgroup label="'.LABEL_dia.'">
		'.doSelectForm($array_dia, $fecha_crea["dia"]).'
		</optgroup>
		</select>
		<select id="'.FORM_LABEL_FechaMes.'" name="'.FORM_LABEL_FechaMes.'">
		<optgroup label="'.LABEL_mes.'">
		'.doSelectForm($array_mes, $fecha_crea["mes"]).'
		</optgroup>
		</select>
		<select id="'.FORM_LABEL_FechaAno.'" name="'.FORM_LABEL_FechaAno.'">
		<optgroup label="'.LABEL_ano.'">
		'.doSelectForm($array_ano, $fecha_crea["ano"]).'
		</optgroup>
		</select>
	                    </div>
	         </div>';


    $rows.='<div class="row mb-3">
	           <label for="dccontributor" class="col-md-3 col-form-label">'.mb_ucfirst(LABEL_Contributor).'</label>
	                    <div class="col-md-9">
	                        <input type="text"
		class="form-control"
		id="dccontributor"
		placeholder="'.LABEL_Contributor.'"
		name="dccontributor"
		value="'.$ARRAYfetchValues["dc:contributor"]["value"].'">
	                    </div>
	         </div>';



    $rows.='<div class="row mb-3">
	           <label for="dcpublisher" class="col-md-3 col-form-label">'.mb_ucfirst(LABEL_Publisher).'</label>
	                    <div class="col-md-9">
	                        <input type="text" class="form-control"
			 id="dcpublisher"
			placeholder="'.LABEL_Publisher.'"
			name="dcpublisher"
			value="'.$ARRAYfetchValues["dc:publisher"]["value"].'">
	                    </div>
	         </div>';

    $rows.='<div class="row mb-3">
	           <label for="dcrights" class="col-md-3 col-form-label">'.mb_ucfirst(LABEL_Rights).'</label>
	                    <div class="col-md-9">
	                        <input type="text" class="form-control"
		 id="dcrights"
		placeholder="'.LABEL_Rights.'"
		name="dcrights"
		value="'.$ARRAYfetchValues["dc:rights"]["value"].'">
	                    </div>
	         </div>';


    $rows.='<div class="row mb-3">
	           <label for="contact_mail" class="col-md-3 col-form-label">'.mb_ucfirst(FORM_LABEL__contactMail).'</label>
	                    <div class="col-md-9">
	                        <input type="text"
			class="form-control"
			id="contact_mail"
			placeholder="'.FORM_LABEL__contactMail.'"
			name="contact_mail"
			value="'.$ARRAYcontactMail["value"].'" type="email">
	                    </div>
	         </div>';

    $rows.='<div class="row mb-3">
	           <label for="keywords" class="col-md-3 col-form-label">'.mb_ucfirst(LABEL_Keywords).'</label>
	                    <div class="col-md-9">
	                        <input type="text" class="form-control"
		 id="keywords"
		placeholder="'.LABEL_Keywords.'"
		name="'.FORM_LABEL_Keywords.'"
		value="'.$array_vocabulario["keywords"].'">
	                    </div>
			 </div>';

    $rows.='<div class="row mb-3">
	           <label for="tipo_lang" class="col-md-3 col-form-label">'.mb_ucfirst(LABEL_TipoLenguaje).'</label>
	                    <div class="col-md-9">
							<select id="tipo_lang" name="tipo">
									'.doSelectForm($array_kos_types, $array_vocabulario["tipo"]).'
							</select>	                    
	                    </div>
	         </div>';
	$rows.='<div class="row mb-3">
	           <label for="vocab_status" class="col-md-3 col-form-label">'.mb_ucfirst(LABEL_StatusVocab).'</label>
	                    <div class="col-md-9">
							<select id="vocab_status" name="vocab_status">
									'.doSelectForm4array($CFG["STATUS_VOCAB"],$arrayCurrentStatusVocab["code"]).'
							</select>	                    
	                    </div>
	         </div>';
    $rows.='<div class="row mb-3">
	           <label for="URIt" class="col-md-3 col-form-label">'.mb_ucfirst(LABEL_URI).'</label>
	                    <div class="col-md-9">
	                        <input type="url" class="form-control" required
		 id="URIt"
		placeholder="'.LABEL_URI.'"
		name="'.FORM_LABEL_URI.'"
		value="'.$array_vocabulario["url_base"].'">
	                    </div>
	         </div>';

    $rows.=HTMLformConfigValues($array_vocabulario);
};//end if main vocab

    $rows.='<div class="row mb-3">
	<div class="col-md-12 text-end">
		<input type="submit" class="btn btn-primary" id="boton" name="boton" value="'.mb_ucfirst(LABEL_Guardar).'"/>
		<a href="admin.php?vocabulario_id=list" class="btn btn-secondary" id="boton_cancelar" title="'.mb_ucfirst(LABEL_Cancelar).'">'.mb_ucfirst(LABEL_Cancelar).'</a>';
    //editor for target vocabularies
if ($array_vocabulario["vocabulario_id"]>1) {
    $rows.='	<input type="button" class="btn btn-danger" id="boton" name="boton" onclick="document.getElementById(\'delete-tvocab\').submit();" value="'.mb_ucfirst(LABEL_eliminar).'"/>';
}
    $rows.='</div>
	</div>';
    $rows.='	</div>
	</div>
	</div>';

    $rows.='</div> <!-- / panel  -->';
    $rows.='<input type="hidden" name="vocabulario_id" id="vocabulario_id" value="'.$array_vocabulario["vocabulario_id"].'"/>';
    $rows.='<input type="hidden" name="task_config" id="task_config" value="configvocab"/>';
    $rows.='</form>';
    //remove form
if ($array_vocabulario["vocabulario_id"]!=='1') {
    $rows.='<form id="delete-tvocab" name="delete-tvocab" action="admin.php?vocabulario_id=3" method="post"><input type="hidden" name="internal_tvocab_id" id="internal_tvocab_id" value="'.$array_vocabulario["vocabulario_id"].'"/><input type="hidden" name="task_config" id="task_config" value="rem_tvocab"/></form>';
}
echo $rows;
