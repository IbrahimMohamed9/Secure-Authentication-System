<?php

use OpenApi\Annotations as OA;

require_once __DIR__ . '/../../more_config.php';

/**
 * @OA\Info(
 *     description="Sssd API",
 *     version="1.0.0",
 *     title="Sssd API",
 *     @OA\Contact(
 *         email="ibrahim.mohamed@stu.ibu.edu.ba"
 *     )
 * )
 * @OA\Server(
 *     description="API Mocking",
 *     url=BASE_API_URL
 * )
 * @OA\OpenApi(
 *     openapi="3.0.0"
 * )
 * @OA\SecurityScheme(
 *     type="apiKey",
 *     in="header",
 *     name="Authentication",
 *     securityScheme="bearerAuth"
 * )
 */
class OpenApi {}
