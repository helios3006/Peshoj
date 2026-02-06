FROM node:20-alpine

# Install libc6-compat for Next.js and OpenJDK for openapi-generator-cli
RUN apk add --no-cache libc6-compat openjdk17-jre

WORKDIR /app

# Copy only package files first to leverage Docker cache
COPY package.json package-lock.json* ./

# Install dependencies
RUN npm install

# Copy the rest of the code
COPY . .

EXPOSE 3000

# Set environment to development
ENV NODE_ENV=development

# Using 'npm run dev' is correct for your compose setup
CMD ["npm", "run", "dev"]