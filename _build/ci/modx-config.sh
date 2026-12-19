#!/usr/bin/env bash
# Renders setup/config.xml for a MODX install.
# Usage: modx-config.sh <modx-root>
set -euo pipefail

root="${1:?MODX root is required}"
root="${root%/}"

cat > "$root/setup/config.xml" <<XML
<modx>
<database_type>mysql</database_type>
<database_server>${MYSQL_HOST:-mysql}</database_server>
<database>${MYSQL_DATABASE:-modx}</database>
<database_user>root</database_user>
<database_password>${MYSQL_ROOT_PASSWORD:-root}</database_password>
<database_connection_charset>utf8mb4</database_connection_charset>
<database_charset>utf8mb4</database_charset>
<database_collation>utf8mb4_unicode_ci</database_collation>
<table_prefix>modx_</table_prefix>
<https_port>443</https_port>
<http_host>localhost</http_host>
<inplace>0</inplace>
<unpacked>0</unpacked>
<language>en</language>
<cmsadmin>admin</cmsadmin>
<cmspassword>AdminAdmin1</cmspassword>
<cmsadminemail>admin@example.com</cmsadminemail>
<core_path>${root}/core/</core_path>
<context_mgr_path>${root}/manager/</context_mgr_path>
<context_mgr_url>/manager/</context_mgr_url>
<context_connectors_path>${root}/connectors/</context_connectors_path>
<context_connectors_url>/connectors/</context_connectors_url>
<context_web_path>${root}/</context_web_path>
<context_web_url>/</context_web_url>
<remove_setup_directory>0</remove_setup_directory>
</modx>
XML
