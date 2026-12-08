**English** | **Español**

# TemaTres

[![License: GPL v2](https://img.shields.io/badge/License-GPL_v2-blue.svg)](https://www.gnu.org/licenses/old-licenses/gpl-2.0.html)
[![Version](https://img.shields.io/badge/Version-4.0-blue)](https://github.com/tematres/TemaTres-Vocabulary-Server)
[![Docker](https://img.shields.io/badge/Docker-supported-blue)](docker/README.md)

**An open-source web application for managing, consulting, exploiting and publishing controlled lexicons, vocabularies, thesauri and lightweight concept-based ontologies.**

## Online demonstration

A public demonstration of TemaTres is available at:

**[Access the TemaTres demonstration](https://r020.com.ar/tematres/demo/)**

Public demonstrations can make controlled vocabularies available for browsing without granting administrative access.

## Overview

TemaTres is a web-based application for creating, editing, consulting and publishing structured knowledge organization systems. It supports preferred terms, alternative and hidden labels, multilingual annotations, hierarchical and associative relations, mappings to external vocabularies and interoperable metadata.

The application combines a relational data model with standards such as SKOS, RDF, JSON-LD, SPARQL, Zthes, MADS, VDEX, TBX and Dublin Core. It is intended for use by libraries, archives, museums, universities, public institutions, research projects and any organization that needs to normalize and exchange controlled terminology.

TemaTres is suitable for developing and maintaining:

- Controlled lexicons and glossaries.
- Thesauri and taxonomies.
- Lists of subjects and classification schemes.
- Terminological resources.
- Authority lists.
- Multilingual vocabularies.
- Lightweight concept-based ontologies.


## Key features

### Vocabulary creation and editing

- Create and maintain preferred terms, alternative terms and hidden labels.
- Register definitions, scope notes, sources, examples and historical or bibliographic notes.
- Work with terms in multiple languages and interface languages.
- Assign internal codes, persistent identifiers and external URIs.
- Manage term candidates before publication.
- Detect and review duplicate terms.
- Track creation and modification dates.
- Maintain source information and provenance.
- Configure published and unpublished vocabulary states.

### Relationship and vocabulary management

- Organize concepts through broader and narrower terms.
- Establish related-term and alternative-term relationships.
- Support multilevel hierarchical structures.
- Add URI mappings to authorities and external vocabularies.
- Publish exact, close, broad, narrow, related and partial mappings.
- Configure which relation abbreviations are visible to visitors.
- Consult and link vocabularies and other sources through their external services.

### Validation and consistency

- Validate valid logical relations between terms (BT->NT, Preferred Term->Alt term, and more)
- TemaTres separates preferred labels from alternative and hidden labels, while relations, notes and mappings preserve the identity and provenance of each concept.
- Validate dates using the strict `YYYY-MM-DD` format.
- Sanitize and bind term names.
- Reduce the risk of duplicate and malformed terms.
- Improve UTF-8 handling for names and searches.
- Provide clear HTTP errors for invalid API requests.
- Preserve stable ordering for recent terms and relations.

### Browsing and visualization

- Browse terms alphabetically and hierarchically.
- Navigate by preferred terms and relations.
- Search vocabulary content and receive suggestions.
- View definitions, notes, sources, codes and mappings.
- Consult candidate lists and candidate details.
- Use quick actions to accept candidates and add relations.
- Review recent changes.
- Generate RSS feeds and sitemap documents.
- Export term lists and hierarchical views as text, HTML or PDF.

### Interoperability and publication

- Export complete vocabularies and individual terms.
- Publish SKOS Core RDF/XML.
- Publish Turtle/RDF.
- Publish JSON-LD and JSON.
- Export Zthes, MADS, VDEX, TBX/TBX-Basic, BS8723 and Topic Maps.
- Publish Dublin Core and MARC 21 XML/MarcXML metadata.
- Export WordPress WXR, sitemap XML, CSV and text formats.
- Create SQL backups for database maintenance and migration.
- Provide XML and JSON web services.
- Configure a SPARQL endpoint.
- Use ETag and HTTP `304` responses for cacheable public services.

### User and vocabulary management

- Manage administrator and regular user roles.
- Support public and private vocabularies.
- Configure multilingual interfaces.
- Configure enabled XML metadata schemas.
- Configure SKOS publication and vocabulary status.
- Configure publicly visible relationships.
- Configure external vocabulary services.
- Export data for backup or migration.

## Data model and standards

TemaTres uses a relational data model to store concepts, labels, relations, notes, sources and mappings. The model is exposed through representations based on W3C and library-community standards:

| Standard or format | Intended use |
|---|---|
| SKOS Core RDF/XML | Representation of concepts, labels and semantic relations |
| RDF/Turtle | Linked Data representation and exchange |
| JSON-LD | JSON-based linked metadata |
| SPARQL | Structured queries for enabled endpoints |
| Dublin Core | Bibliographic and descriptive metadata |
| MADS | Authority and descriptive metadata |
| Zthes | Thesaurus exchange |
| VDEX | Exchange of vocabulary definitions |
| TBX/TBX-Basic | Terminological resources |
| MARC 21 XML | Library authority and bibliographic exchange |



## Import and normalization

TemaTres supports importing:

- SKOS RDF/XML.
- Plain text.
- MARC 21 XML/MarcXML.
- TXT tabular or hierarchical content.
- SKOS, taxonomy and other terminological content supported by its import tools.

Import and maintenance processes can support normalization by:

- Selecting preferred labels.
- Converting variants into alternative or hidden labels.
- Removing or reviewing duplicate terms.
- Validating hierarchical and associative relations.
- Importing definitions and scope notes.
- Assigning correspondence identifiers to external concepts.
- Reviewing candidate terms before publication.
- Preserving source and update information.

The system also provides data to reconcile equivalent concepts between vocabularies without forcing the replacement of local identifiers or the deletion of existing relationships.

## Applications

TemaTres can be used in educational, research and professional contexts:

- Development and maintenance of bibliographic or archival thesauri.
- Controlled vocabularies for libraries and museums.
- Institutional taxonomies.
- Technical glossaries and professional terminologies.
- Subject lists and classification schemes.
- Multilingual thesauri.
- Names and subject authorities.
- Concept management for websites and search engines.
- Linked Data applications.
- Documentary normalization and reconciliation.
- Preparation of data for lightweight ontologies and semantic applications.
- Teaching and learning about knowledge organization and Semantic Web technologies.

## Online demo

An online TemaTres installation is available as a public demonstration:

**[Access the TemaTres demo](https://r020.com.ar/tematres/demo/)**

Public vocabularies can be browsed without administrator credentials. Administrative functions, user management and vocabulary creation must be performed by an authorized account.

## System requirements

The recommended environment for a traditional installation is:

| Component | Requirement |
|---|---|
| Web server | Apache or another server with URL rewriting support |
| Application environment | PHP 7.4 or newer |
| Database | MySQL 5.0 or MariaDB |
| PHP extensions | cURL and XML |
| Optional deployment | Docker Compose |

All required application libraries are included in the distribution.

No Composer or npm installation is required for the application itself.

## Quick installation

1. Download or clone this repository.
2. Copy the application files to the web document root.
3. Configure the database connection in `vocab/db.tematres.php`.
4. Open the configured vocabulary URL in a web browser.
5. Run `vocab/install.php`.
6. Create the administrator account and initial vocabulary.
7. Open the vocabulary and start creating or importing terms.

The `vocab` directory can be renamed or copied to support multiple vocabulary installations. Database table prefixes and configuration parameters must be adjusted accordingly.

Before upgrading or migrating an existing installation:

1. Make a SQL database backup.
2. Preserve the existing configuration and database credentials.
3. Replace the application code.
4. Open the administrator maintenance menu.
5. Apply the available database update procedures.

## Docker installation

A Docker deployment is included in the repository.

```bash
cp docker/.env.example docker/.env
# Set TEMATRES_DB_PASSWORD in docker/.env
docker compose -f docker/docker-compose.yml --env-file docker/.env up -d --build
```

Open `http://localhost:8080/vocab/install.php`, create the vocabulary and administrator account, and then use `http://localhost:8080/vocab/`.

The database is stored in a persistent Docker volume. Detailed backup, restore, proxy and PHP version instructions are available in [docker/README.md](docker/README.md).

## Documentation

The project documentation is available on the TemaTres website:

| Document | Link |
|---|---|
| Project documentation | [Vocabulary Server Wiki](https://github.com/tematres/TemaTres-Vocabulary-Server/wiki) |
| Manuals and tutorials | [TemaTres manuals](https://vocabularyserver.com/web/items/browse?collection=3) |
| Known vocabularies | [TemaTres examples](https://www.vocabularyserver.com/vocabularies/) |
| Docker deployment | [Docker README](docker/README.md) |
| Release history | [Changelog](changelog.md) |

Community translations are available through Crowdin:

**[TemaTres Crowdin project](https://crowdin.com/project/tematres)**

## Technologies and dependencies

TemaTres is developed using PHP, MySQL/MariaDB, HTML, CSS and JavaScript.

The distribution includes libraries for RDF/SKOS processing, XML export, database access, mail delivery, PDF generation and responsive web interfaces.

| Library or technology | Purpose |
|---|---|
| Bootstrap 5 | Responsive user interface |
| TinyMCE | Rich-text editing |
| ARC2 | RDF and semantic web processing |
| PHPMailer | Email delivery |
| ADOdb | Database abstraction |
| FPDF | PDF generation |
| HTML Purifier | Sanitization of HTML content |

Third-party libraries retain their respective licenses.

## Author

**Diego Ferreyra**

TemaTres project author and maintainer.

- Email: <tematres@r020.com.ar>
- Website: <https://www.vocabularyserver.com>

## Citation

If you use TemaTres in research, teaching or software development, identify the release or commit used and cite the project as:

**Ferreyra, Diego. TemaTres: The way to manage formal representations of knowledge.**

The TemaTres website provides examples of vocabularies and documentation that may be cited separately when applicable.

## License

TemaTres is distributed under the [GNU General Public License, version 2](https://www.gnu.org/licenses/old-licenses/gpl-2.0.html).

Copyright (C) 2004-2026 Diego Ferreyra.

Third-party libraries and external data sources remain subject to their respective licenses.

## Feedback and contributions

Bug reports, suggestions and contributions are welcome.

Please use the GitHub Issues section to report problems, propose improvements or discuss new features. Community pull requests and multilingual contributions are also welcome.
