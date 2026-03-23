<?php

namespace App\Controller\Api;

use App\Repository\SoftwareVersionRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

/**
 * API endpoint replicating the original ConnectedSiteController::softwareDownload logic.
 *
 * POST /api/carplay/software/version
 */
class FirmwareController extends AbstractController
{
    // HW version patterns — standard hardware
    private const PATTERN_ST  = '/^CPAA_[0-9]{4}\.[0-9]{2}\.[0-9]{2}(_[A-Z]+)?$/i';
    private const PATTERN_GD  = '/^CPAA_G_[0-9]{4}\.[0-9]{2}\.[0-9]{2}(_[A-Z]+)?$/i';

    // HW version patterns — LCI hardware
    private const PATTERN_LCI_CIC = '/^B_C_[0-9]{4}\.[0-9]{2}\.[0-9]{2}$/i';
    private const PATTERN_LCI_NBT = '/^B_N_G_[0-9]{4}\.[0-9]{2}\.[0-9]{2}$/i';
    private const PATTERN_LCI_EVO = '/^B_E_G_[0-9]{4}\.[0-9]{2}\.[0-9]{2}$/i';

    // Latest version labels shown in the "update available" message
    private const LATEST_STANDARD = 'v3.3.7';
    private const LATEST_LCI      = 'v3.4.4';

    public function __construct(private readonly SoftwareVersionRepository $repo) {}

    #[Route('/api/carplay/software/version', name: 'api_firmware_version', methods: ['POST'])]
    public function check(Request $request): JsonResponse
    {
        $version    = (string) $request->request->get('version', '');
        $hwVersion  = (string) $request->request->get('hwVersion', '');

        // --- Validate required fields ---
        if (empty($version)) {
            return new JsonResponse(['msg' => 'Version is required']);
        }

        if (empty($hwVersion)) {
            return new JsonResponse(['msg' => 'HW Version is required']);
        }

        // --- Identify hardware type from hwVersion ---
        $stBool    = false;
        $gdBool    = false;
        $isLci     = false;
        $lciHwType = '';
        $hwValid   = false;

        if (preg_match(self::PATTERN_ST, $hwVersion)) {
            $hwValid = true;
            $stBool  = true;
        }

        if (preg_match(self::PATTERN_GD, $hwVersion)) {
            $hwValid = true;
            $gdBool  = true;
        }

        if (preg_match(self::PATTERN_LCI_CIC, $hwVersion)) {
            $hwValid   = true;
            $isLci     = true;
            $lciHwType = 'CIC';
            $stBool    = true;
        } elseif (preg_match(self::PATTERN_LCI_NBT, $hwVersion)) {
            $hwValid   = true;
            $isLci     = true;
            $lciHwType = 'NBT';
            $gdBool    = true;
        } elseif (preg_match(self::PATTERN_LCI_EVO, $hwVersion)) {
            $hwValid   = true;
            $isLci     = true;
            $lciHwType = 'EVO';
            $gdBool    = true;
        }

        if (!$hwValid) {
            return new JsonResponse([
                'msg' => 'There was a problem identifying your software. Contact us for help.',
            ]);
        }

        // --- Strip leading 'v' from version string ---
        if (str_starts_with(strtolower($version), 'v')) {
            $version = substr($version, 1);
        }

        // --- Find matching entries ---
        $entries = $this->repo->findBySystemVersionAlt($version);

        foreach ($entries as $entry) {
            $isLciEntry = $entry->isLci();

            // Standard HW must only match standard entries, LCI HW must only match LCI entries
            if ($isLci !== $isLciEntry) {
                continue;
            }

            // For LCI, also verify the hardware type (CIC / NBT / EVO) appears in the entry name
            if ($isLci && stripos($entry->getName(), $lciHwType) === false) {
                continue;
            }

            if ($entry->isLatest()) {
                return new JsonResponse([
                    'versionExist' => true,
                    'msg'          => 'Your system is upto date!',
                    'link'         => '',
                    'st'           => '',
                    'gd'           => '',
                ]);
            }

            $stLink = $stBool ? ($entry->getSt() ?? '') : '';
            $gdLink = $gdBool ? ($entry->getGd() ?? '') : '';

            $latestLabel = $isLci ? self::LATEST_LCI : self::LATEST_STANDARD;

            return new JsonResponse([
                'versionExist' => true,
                'msg'          => 'The latest version of software is ' . $latestLabel . ' ',
                'link'         => $entry->getLink() ?? '',
                'st'           => $stLink,
                'gd'           => $gdLink,
            ]);
        }

        // No matching entry found
        return new JsonResponse([
            'versionExist' => false,
            'msg'          => 'There was a problem identifying your software. Contact us for help.',
            'link'         => '',
            'st'           => '',
            'gd'           => '',
        ]);
    }
}
