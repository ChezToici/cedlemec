<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
require_once __DIR__ . '/admin.php';

$action = $_GET['action'] ?? '';
$input = getJsonInput();

switch ($action) {
    case 'login':
        loginAction($input);
        break;

    case 'get_users':
        getUsersAction();
        break;

    case 'import_contacts':
        importContactsAction($input);
        break;

    case 'delete_user':
        deleteUserAction($input);
        break;

    case 'delete_users':
        deleteUsersAction($input);
        break;

    case 'delete_all_users':
        deleteAllUsersAction();
        break;

    case 'get_email_config':
        getEmailConfigAction();
        break;

    case 'save_email_config':
        saveEmailConfigAction($input);
        break;

    case 'test_email':
        testEmailAction($input);
        break;

    case 'test_publication':
        testPublicationAction($input);
        break;

    case 'get_publications':
        getPublicationsAction();
        break;

    case 'publish':
        publishAction($input);
        break;

    case 'delete_publication':
        deletePublicationAction($input);
        break;

    case 'delete_publications':
        deletePublicationsAction($input);
        break;

    case 'get_email_stats':
        getEmailStatsAction();
        break;

    case 'get_queue':
        getQueueAction($input);
        break;

    case 'get_email_logs':
        getEmailLogsAction($input);
        break;

    case 'reset_limits':
        resetLimitsAction($input);
        break;

    case 'delete_email_logs':
        deleteEmailLogsAction($input);
        break;

    case 'process_queue_now':
    processQueueNowAction($input);
    break;

    case 'retry_failed_queue':
        retryFailedQueueAction($input);
        break;

    case 'clear_queue':
        clearQueueAction($input);
        break;

    default:
        jsonResponse(['success' => false, 'error' => 'Route inconnue'], 404);
}