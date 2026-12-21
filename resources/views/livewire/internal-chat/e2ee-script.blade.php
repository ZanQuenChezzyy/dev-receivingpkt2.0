@once
    <script>
        (function () {
            if (window.PktChatE2ee) {
                return;
            }

            const DB_NAME = 'pkt-internal-chat-e2ee';
            const DB_VERSION = 1;
            const STORE_NAME = 'keys';
            const PBKDF2_ITERATIONS = 310000;
            const HKDF_SALT = 'pkt-chat-e2ee-v1';

            const textEncoder = new TextEncoder();
            const textDecoder = new TextDecoder();

            const conversationKeyCache = new Map();
            const plaintextCache = new Map();

            function bytesToBase64(bytes) {
                const arr = bytes instanceof Uint8Array ? bytes : new Uint8Array(bytes);
                let binary = '';
                const chunkSize = 0x8000;
                for (let i = 0; i < arr.length; i += chunkSize) {
                    binary += String.fromCharCode.apply(null, arr.subarray(i, i + chunkSize));
                }
                return btoa(binary);
            }

            function base64ToBytes(base64) {
                const binary = atob(String(base64 || ''));
                const bytes = new Uint8Array(binary.length);
                for (let i = 0; i < binary.length; i++) {
                    bytes[i] = binary.charCodeAt(i);
                }
                return bytes;
            }

            function bytesToHex(bytes) {
                const arr = bytes instanceof Uint8Array ? bytes : new Uint8Array(bytes);
                return Array.from(arr)
                    .map((b) => b.toString(16).padStart(2, '0').toUpperCase())
                    .join('');
            }

            function openKeyDb() {
                return new Promise((resolve, reject) => {
                    if (!window.indexedDB) {
                        reject(new Error('IndexedDB tidak tersedia.'));
                        return;
                    }
                    const request = window.indexedDB.open(DB_NAME, DB_VERSION);
                    request.onupgradeneeded = () => {
                        const db = request.result;
                        if (!db.objectStoreNames.contains(STORE_NAME)) {
                            db.createObjectStore(STORE_NAME);
                        }
                    };
                    request.onsuccess = () => resolve(request.result);
                    request.onerror = () => reject(request.error || new Error('Gagal membuka IndexedDB.'));
                });
            }

            function storageSlot(userId, keyVersion, fingerprint) {
                return 'u:' + String(userId) + ':v:' + String(keyVersion) + ':fp:' + String(fingerprint || '');
            }

            async function computeFingerprint(publicKeyJwk) {
                const jwk = typeof publicKeyJwk === 'string' ? JSON.parse(publicKeyJwk) : publicKeyJwk;
                const canonical = JSON.stringify({
                    crv: jwk.crv,
                    kty: jwk.kty,
                    x: jwk.x,
                    y: jwk.y,
                });
                const digest = await window.crypto.subtle.digest('SHA-256', textEncoder.encode(canonical));
                const hex = bytesToHex(new Uint8Array(digest)).slice(0, 16);
                return hex.match(/.{1,4}/g).join('-');
            }

            async function derivePinWrappingKey(pin, saltBytes) {
                const baseKey = await window.crypto.subtle.importKey(
                    'raw',
                    textEncoder.encode(String(pin)),
                    'PBKDF2',
                    false,
                    ['deriveKey'],
                );

                return window.crypto.subtle.deriveKey(
                    {
                        name: 'PBKDF2',
                        salt: saltBytes,
                        iterations: PBKDF2_ITERATIONS,
                        hash: 'SHA-256',
                    },
                    baseKey,
                    { name: 'AES-GCM', length: 256 },
                    false,
                    ['encrypt', 'decrypt'],
                );
            }

            async function importPublicKey(publicKeyJwk) {
                const jwk = typeof publicKeyJwk === 'string' ? JSON.parse(publicKeyJwk) : publicKeyJwk;
                return window.crypto.subtle.importKey(
                    'jwk',
                    jwk,
                    { name: 'ECDH', namedCurve: 'P-256' },
                    false,
                    [],
                );
            }

            window.PktChatE2ee = {
                isSupported() {
                    return Boolean(
                        window.isSecureContext &&
                        window.crypto &&
                        window.crypto.subtle &&
                        window.indexedDB
                    );
                },

                clearMemoryCaches() {
                    conversationKeyCache.clear();
                    plaintextCache.clear();
                },

                async createAndWrapKeypair(pin) {
                    const keyPair = await window.crypto.subtle.generateKey(
                        { name: 'ECDH', namedCurve: 'P-256' },
                        true,
                        ['deriveBits'],
                    );

                    const publicJwkObj = await window.crypto.subtle.exportKey('jwk', keyPair.publicKey);
                    const publicKeyJwk = JSON.stringify({
                        kty: publicJwkObj.kty,
                        crv: publicJwkObj.crv,
                        x: publicJwkObj.x,
                        y: publicJwkObj.y,
                    });
                    const fingerprint = await computeFingerprint(publicJwkObj);

                    const pkcs8Buffer = await window.crypto.subtle.exportKey('pkcs8', keyPair.privateKey);
                    const salt = window.crypto.getRandomValues(new Uint8Array(16));
                    const iv = window.crypto.getRandomValues(new Uint8Array(12));
                    const wrappingKey = await derivePinWrappingKey(pin, salt);

                    const wrappedBuffer = await window.crypto.subtle.encrypt(
                        { name: 'AES-GCM', iv },
                        wrappingKey,
                        pkcs8Buffer,
                    );

                    const nonExtractablePrivateKey = await window.crypto.subtle.importKey(
                        'pkcs8',
                        pkcs8Buffer,
                        { name: 'ECDH', namedCurve: 'P-256' },
                        false,
                        ['deriveBits'],
                    );

                    return {
                        publicKeyJwk,
                        encryptedPrivateKey: bytesToBase64(wrappedBuffer),
                        keySalt: bytesToBase64(salt),
                        keyIv: bytesToBase64(iv),
                        fingerprint,
                        privateKey: nonExtractablePrivateKey,
                    };
                },

                async saveLocalPrivateKey(userId, keyVersion, fingerprint, privateKey) {
                    try {
                        const db = await openKeyDb();
                        const slot = storageSlot(userId, keyVersion, fingerprint);
                        return await new Promise((resolve) => {
                            const tx = db.transaction(STORE_NAME, 'readwrite');
                            tx.objectStore(STORE_NAME).put(privateKey, slot);
                            tx.oncomplete = () => {
                                db.close();
                                resolve(true);
                            };
                            tx.onerror = () => {
                                db.close();
                                resolve(false);
                            };
                        });
                    } catch (e) {
                        return false;
                    }
                },

                async loadLocalPrivateKey(userId, keyVersion, fingerprint) {
                    try {
                        const db = await openKeyDb();
                        const slot = storageSlot(userId, keyVersion, fingerprint);
                        return await new Promise((resolve) => {
                            const tx = db.transaction(STORE_NAME, 'readonly');
                            const req = tx.objectStore(STORE_NAME).get(slot);
                            req.onsuccess = () => {
                                db.close();
                                resolve(req.result || null);
                            };
                            req.onerror = () => {
                                db.close();
                                resolve(null);
                            };
                        });
                    } catch (e) {
                        return null;
                    }
                },

                async clearLocalPrivateKey(userId, keyVersion, fingerprint) {
                    this.clearMemoryCaches();
                    try {
                        const db = await openKeyDb();
                        const slot = storageSlot(userId, keyVersion, fingerprint);
                        await new Promise((resolve) => {
                            const tx = db.transaction(STORE_NAME, 'readwrite');
                            tx.objectStore(STORE_NAME).delete(slot);
                            tx.oncomplete = () => {
                                db.close();
                                resolve(true);
                            };
                            tx.onerror = () => {
                                db.close();
                                resolve(false);
                            };
                        });
                    } catch (e) {
                        // Abaikan jika IndexedDB tidak bisa diakses.
                    }
                },

                async unlockAndStoreKey(userId, keyPayload, pin) {
                    const salt = base64ToBytes(keyPayload.key_salt);
                    const iv = base64ToBytes(keyPayload.key_iv);
                    const wrapped = base64ToBytes(keyPayload.encrypted_private_key);
                    const wrappingKey = await derivePinWrappingKey(pin, salt);

                    const pkcs8Buffer = await window.crypto.subtle.decrypt(
                        { name: 'AES-GCM', iv },
                        wrappingKey,
                        wrapped,
                    );

                    const privateKey = await window.crypto.subtle.importKey(
                        'pkcs8',
                        pkcs8Buffer,
                        { name: 'ECDH', namedCurve: 'P-256' },
                        false,
                        ['deriveBits'],
                    );

                    await this.saveLocalPrivateKey(
                        userId,
                        keyPayload.key_version,
                        keyPayload.fingerprint,
                        privateKey,
                    );

                    return privateKey;
                },

                async importAndStorePrivateJwk(userId, keyVersion, fingerprint, privateKeyJwk) {
                    const jwk = typeof privateKeyJwk === 'string' ? JSON.parse(privateKeyJwk) : privateKeyJwk;
                    const privateKey = await window.crypto.subtle.importKey(
                        'jwk',
                        jwk,
                        { name: 'ECDH', namedCurve: 'P-256' },
                        false,
                        ['deriveBits'],
                    );

                    await this.saveLocalPrivateKey(userId, keyVersion, fingerprint, privateKey);

                    return privateKey;
                },

                async deriveConversationKey(myPrivateKey, otherPublicKeyJwk, convId, userOneId, userTwoId, userOneVer, userTwoVer) {
                    const cacheKey = [
                        convId,
                        userOneId,
                        userTwoId,
                        userOneVer,
                        userTwoVer,
                        String(otherPublicKeyJwk || '').slice(0, 32),
                    ].join(':');

                    if (conversationKeyCache.has(cacheKey)) {
                        return conversationKeyCache.get(cacheKey);
                    }

                    const otherPublicKey = await importPublicKey(otherPublicKeyJwk);
                    const sharedBits = await window.crypto.subtle.deriveBits(
                        { name: 'ECDH', public: otherPublicKey },
                        myPrivateKey,
                        256,
                    );

                    const hkdfKey = await window.crypto.subtle.importKey(
                        'raw',
                        sharedBits,
                        'HKDF',
                        false,
                        ['deriveKey'],
                    );

                    const info = 'conv:' + convId + ':' + userOneId + ':' + userTwoId + ':v' + userOneVer + ':' + userTwoVer;
                    const aesKey = await window.crypto.subtle.deriveKey(
                        {
                            name: 'HKDF',
                            hash: 'SHA-256',
                            salt: textEncoder.encode(HKDF_SALT),
                            info: textEncoder.encode(info),
                        },
                        hkdfKey,
                        { name: 'AES-GCM', length: 256 },
                        false,
                        ['encrypt', 'decrypt'],
                    );

                    conversationKeyCache.set(cacheKey, aesKey);
                    return aesKey;
                },

                async encryptText(plaintext, myPrivateKey, otherPublicKeyJwk, convId, userOneId, userTwoId, userOneVer, userTwoVer) {
                    const aesKey = await this.deriveConversationKey(
                        myPrivateKey,
                        otherPublicKeyJwk,
                        convId,
                        userOneId,
                        userTwoId,
                        userOneVer,
                        userTwoVer,
                    );
                    const iv = window.crypto.getRandomValues(new Uint8Array(12));
                    const cipherBuffer = await window.crypto.subtle.encrypt(
                        { name: 'AES-GCM', iv },
                        aesKey,
                        textEncoder.encode(plaintext),
                    );

                    return {
                        ciphertext: bytesToBase64(cipherBuffer),
                        iv: bytesToBase64(iv),
                        version: 1,
                    };
                },

                async decryptText(ciphertextB64, ivB64, myPrivateKey, otherPublicKeyJwk, convId, userOneId, userTwoId, userOneVer, userTwoVer, msgCacheKey) {
                    if (msgCacheKey && plaintextCache.has(msgCacheKey)) {
                        return plaintextCache.get(msgCacheKey);
                    }

                    const aesKey = await this.deriveConversationKey(
                        myPrivateKey,
                        otherPublicKeyJwk,
                        convId,
                        userOneId,
                        userTwoId,
                        userOneVer,
                        userTwoVer,
                    );

                    const iv = base64ToBytes(ivB64);
                    const cipherBytes = base64ToBytes(ciphertextB64);

                    const plainBuffer = await window.crypto.subtle.decrypt(
                        { name: 'AES-GCM', iv },
                        aesKey,
                        cipherBytes,
                    );

                    const plaintext = textDecoder.decode(plainBuffer);
                    if (msgCacheKey) {
                        plaintextCache.set(msgCacheKey, plaintext);
                    }
                    return plaintext;
                },
            };
        })();
    </script>
@endonce
