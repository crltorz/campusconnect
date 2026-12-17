FROM ghcr.io/cirruslabs/flutter:3.50.3 AS build

WORKDIR /app

COPY pubspec.yaml pubspec.lock ./
RUN flutter pub get

COPY . .

ARG API_BASE_URL=https://campusconnect-oliveros-production.up.railway.app/api/v1
RUN flutter build web --release --dart-define=API_BASE_URL="${API_BASE_URL}"

FROM nginx:alpine

COPY nginx.conf /etc/nginx/conf.d/default.conf
COPY --from=build /app/build/web /usr/share/nginx/html

EXPOSE 8080
