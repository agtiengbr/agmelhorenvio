<?php

require_once 'AgMelhorEnvioCommunicator.php';

class AgMelhorEnvioAgenciesGetter extends AgMelhorEnvioCommunicator
{
	public function get()
	{
        $parsed_response = json_decode(
            $this->doRequest('GET', 'shipment/agencies'),
            false,
            512,
            JSON_THROW_ON_ERROR
        );

        if (!is_array($parsed_response)) {
            if (is_object($parsed_response) && isset($parsed_response->data) && is_array($parsed_response->data)) {
                $parsed_response = $parsed_response->data;
            } else {
                throw new UnexpectedValueException('Resposta inválida ao consultar as agências do Melhor Envio.');
            }
        }

        $return = [];
        $companiesByData = [];

        // Release each decoded entry as its agency object is built.
        while ($parsed_response) {
            $agency = array_pop($parsed_response);
            if (!is_object($agency)) {
                continue;
            }

            $obj = new AgMelhorEnvioRemoteAgency;

            $address = new AgMelhorEnvioRemoteAddress;
            $address->setAddress($agency->address?->address);
            $address->setCity($agency->address?->city?->city);
            $address->setUf($agency->address?->city?->state?->state_abbr);

            $obj->setId($agency->id ?? null)
            	->setName($agency->name ?? null)
            	->setInitials($agency->initials ?? null)
				->setCode($agency->code ?? null)
            	->setCompanyName($agency->company_name ?? null)
            	->setStatus($agency->status ?? null)
            	->setEmail($agency->email ?? null)
            	->setAddress($address);

			$companies = [];
            $agencyCompanies = $agency->companies ?? [];
            if (is_object($agencyCompanies)) {
                $agencyCompanies = (array) $agencyCompanies;
            }
            if (is_array($agencyCompanies)) {
                foreach ($agencyCompanies as $company) {
                    if (!is_object($company)) {
                        continue;
                    }
                    // The directory repeats the same carrier metadata across thousands of agencies.
                    $companyKey = serialize($company);
                    $companiesByData[$companyKey] ??= (new AgMelhorEnvioCompany)
                        ->setId($company->id ?? null)
                        ->setName($company->name ?? null)
                        ->setHasGroupedVolumes($company->has_grouped_volumes ?? null)
                        ->setAvailable($company->available ?? null)
                        ->setStatus($company->status ?? null)
                        ->setPicture($company->picture ?? null)
                        ->setUseOwnContract($company->use_own_contract ?? null)
                        ->setBatchSize($company->batch_size ?? null);
                    $companies[] = $companiesByData[$companyKey];
                }
            }

            $serviceIds = [];
            foreach ((array) ($agency->services ?? []) as $service) {
                $id = is_object($service) ? ($service->id ?? $service->service_id ?? null) : $service;
                $id = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($id !== false) {
                    $serviceIds[] = $id;
                }
            }
            $obj->setServiceIds($serviceIds);
			$obj->setCompanies($companies);
         	$return[] = $obj;
        }

        return array_reverse($return);
	}
}
