<?php
/**
 * Security experts: a rich, self-managed profile category in the experts directory, with
 * engagement requests and an MCP server so experts can run it from their own AI agent.
 * Builds on inc/experts/ (directory, approval) and the profiles track (IAM/ProsperGenics login,
 * photo). See docs/SECURITY-EXPERTS.md.
 */

defined( 'ABSPATH' ) || exit;

$_pgse_dir = __DIR__ . '/security-experts/';
require $_pgse_dir . 'schema.php';     // the profile shape + validation (pure)
require $_pgse_dir . 'data.php';       // storage, status, verification, public view model
require $_pgse_dir . 'requests.php';   // engagement requests (store first, mail second)
require $_pgse_dir . 'tokens.php';     // personal, MCP-only access tokens
require $_pgse_dir . 'api.php';        // service layer shared by REST and MCP
require $_pgse_dir . 'render.php';     // public page markup + request form
require $_pgse_dir . 'routes.php';     // /profile/security/, public profile, request POST
require $_pgse_dir . 'rest.php';       // editor REST API
require $_pgse_dir . 'mcp.php';        // MCP endpoint
require $_pgse_dir . 'admin.php';      // staff approve / verify
// Credited security researchers (not hired experts): settings, import, contact relay, invitation, pages
require $_pgse_dir . 'researchers.php';
require $_pgse_dir . 'researcher-contact.php';
require $_pgse_dir . 'researcher-pages.php';
require $_pgse_dir . 'researcher-health.php';
require $_pgse_dir . 'researcher-admin.php';
require $_pgse_dir . 'team-contact.php';   // the contact form on team pages (same relay, jw-9501)
unset( $_pgse_dir );
