<?php

/**
 * @OA\PathItem(
 *     path="/nvd"
 * )
 */

class NvdPaths {

    /**
     * @OA\Get(
     *     path="/nvd",
     *     tags={"nvd"},
     *     summary="Search NIST NVD vulnerabilities by CVE ID or keyword",
     *     description="Queries the NIST NVD v2.0 API through the backend service and returns normalized CVE records.",
     *     @OA\Parameter(
     *         name="q",
     *         in="query",
     *         required=true,
     *         description="CVE ID such as CVE-2021-44228 or software keyword such as openssl",
     *         @OA\Schema(type="string", minLength=2, maxLength=100, example="openssl")
     *     ),
     *     @OA\Parameter(
     *         name="severity",
     *         in="query",
     *         required=false,
     *         description="Optional CVSS severity filter",
     *         @OA\Schema(type="string", enum={"LOW", "MEDIUM", "HIGH", "CRITICAL"}, example="HIGH")
     *     ),
     *     @OA\Response(
     *         response="200",
     *         description="Matching CVE records from NIST NVD",
     *         @OA\JsonContent(
     *             @OA\Property(
     *                 property="results",
     *                 type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="id", type="string", example="CVE-2021-44228"),
     *                     @OA\Property(property="published", type="string", example="2021-12-10"),
     *                     @OA\Property(property="severity", type="string", example="CRITICAL"),
     *                     @OA\Property(property="description", type="string", example="Apache Log4j2 2.0-beta9 through 2.15.0 JNDI features..."),
     *                     @OA\Property(property="nvdUrl", type="string", example="https://nvd.nist.gov/vuln/detail/CVE-2021-44228")
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response="400", description="Invalid or missing query parameter"),
     *     @OA\Response(response="500", description="Unexpected server error"),
     *     @OA\Response(response="503", description="NIST NVD service unavailable or rate limit reached")
     * )
     */
    public function search_nvd() {}
}