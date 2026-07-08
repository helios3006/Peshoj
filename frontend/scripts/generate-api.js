#!/usr/bin/env node
/* eslint-disable @typescript-eslint/no-require-imports */

const fs = require('fs')
const path = require('path')
const axios = require('axios')
const { execSync } = require('child_process')

// Configuration
const API_URL =
  process.env.API_URL_INTERNAL ||
  process.env.NEXT_PUBLIC_BACKEND_URL ||
  'http://backend:8000'
const OPENAPI_TEMP = './.openapi-temp/api.json'
const OPENAPI_PROCESSED = './.openapi-temp/api-processed.json'
const OUTPUT_DIR = './src/api/generated'

console.log('🚀 Generating API client from OpenAPI spec...\n')

async function generate() {
  try {
    // Step 1: Fetch OpenAPI spec
    console.log('📥 Fetching OpenAPI specification from', `${API_URL}/api.json`)
    const response = await axios.get(`${API_URL}/api.json`)

    // Ensure temp directory exists
    const tempDir = path.dirname(OPENAPI_TEMP)
    if (!fs.existsSync(tempDir)) {
      fs.mkdirSync(tempDir, { recursive: true })
    }

    // Save original spec
    fs.writeFileSync(OPENAPI_TEMP, JSON.stringify(response.data, null, 2))
    console.log('✓ OpenAPI spec saved to', OPENAPI_TEMP, '\n')

    // Step 2: Process OpenAPI spec (remove hardcoded server URL)
    console.log('🔧 Processing OpenAPI spec...')
    const processedSpec = { ...response.data }
    // Remove servers to use baseURL from axios config instead
    delete processedSpec.servers
    fs.writeFileSync(OPENAPI_PROCESSED, JSON.stringify(processedSpec, null, 2))
    console.log('✓ Spec processed\n')

    // Step 3: Generate TypeScript API client with openapi-generator-cli
    console.log('🔧 Generating TypeScript Axios client...')

    // Ensure output directory exists
    if (!fs.existsSync(OUTPUT_DIR)) {
      fs.mkdirSync(OUTPUT_DIR, { recursive: true })
    }

    execSync(
      `npx @openapitools/openapi-generator-cli generate \
        -i ${OPENAPI_PROCESSED} \
        -g typescript-axios \
        -o ${OUTPUT_DIR} \
        --additional-properties=usePromises=true,typescriptThreePlus=true,useSingleRequestParameter=false,modelPropertyNaming=snake_case,paramNaming=snake_case`,
      { stdio: 'inherit' },
    )
    console.log('✓ API client generated\n')

    console.log('✅ All done!')
    console.log('Generated files:')
    console.log(`  - ${OUTPUT_DIR}/ (TypeScript Axios API client)`)
  } catch (error) {
    console.error('❌ Error:', error.message)
    if (error.response) {
      console.error('Backend responded with:', error.response.status)
      console.error('Make sure your Laravel backend is running at', API_URL)
    }
    process.exit(1)
  }
}

generate()
