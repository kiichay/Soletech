import React, { useState } from 'react'
import {
  View,
  Text,
  TextInput,
  TouchableOpacity,
  ScrollView,
  StyleSheet,
  Alert,
  ActivityIndicator,
  Image,
  Modal,
  KeyboardAvoidingView,
  Platform,
} from 'react-native'
import { Ionicons } from '@expo/vector-icons'
import * as ImagePicker from 'expo-image-picker'
import * as DocumentPicker from 'expo-document-picker'

// Colors matching web design
const COLORS = {
  primary: '#c4a079',
  secondary: '#f1c493',
  accent: '#e19a52',
  dark: '#4a2c2a',
  white: '#fff',
  light: '#f5f5f5',
  error: '#d32f2f',
}

interface RegistrationData {
  firstname: string
  lastname: string
  middleinitial: string
  contactnumber: string
  address: string
  username: string
  password: string
  email: string
  photo: string | null
  document: DocumentPicker.DocumentPickerAsset | null
}

interface VerificationModalProps {
  visible: boolean
  onVerify: (code: string) => Promise<void>
  loading: boolean
}

// Verification Modal Component
const VerificationModal: React.FC<VerificationModalProps> = ({ visible, onVerify, loading }) => {
  const [code, setCode] = useState('')
  const [error, setError] = useState('')

  const handleVerify = async () => {
    if (!code.trim()) {
      setError('Please enter the verification code.')
      return
    }

    if (code.length !== 6 || !/^\d+$/.test(code)) {
      setError('Verification code must be 6 digits.')
      return
    }

    setError('')
    await onVerify(code)
  }

  return (
    <Modal visible={visible} transparent animationType="fade">
      <View style={styles.modalOverlay}>
        <View style={styles.modalContent}>
          <Text style={styles.modalTitle}>Enter Verification Code</Text>
          <Text style={styles.modalSubtitle}>
            We sent a 6-digit code to your email. Enter it below to complete registration:
          </Text>

          <TextInput
            style={styles.codeInput}
            placeholder="000000"
            maxLength={6}
            keyboardType="number-pad"
            value={code}
            onChangeText={(text) => {
              setCode(text)
              setError('')
            }}
            editable={!loading}
            placeholderTextColor="#999"
          />

          {error && <Text style={styles.errorText}>{error}</Text>}

          <TouchableOpacity
            style={[styles.verifyButton, loading && styles.disabledButton]}
            onPress={handleVerify}
            disabled={loading}
          >
            {loading ? (
              <ActivityIndicator color={COLORS.white} />
            ) : (
              <Text style={styles.verifyButtonText}>Verify & Complete Registration</Text>
            )}
          </TouchableOpacity>
        </View>
      </View>
    </Modal>
  )
}

// Main Registration Screen
const SellerRegistrationScreen: React.FC<{ navigation: any }> = ({ navigation }) => {
  const [step, setStep] = useState<'form' | 'verify'>('form')
  const [formData, setFormData] = useState<RegistrationData>({
    firstname: '',
    lastname: '',
    middleinitial: '',
    contactnumber: '',
    address: '',
    username: '',
    password: '',
    email: '',
    photo: null,
    document: null,
  })

  const [confirmPassword, setConfirmPassword] = useState('')
  const [loading, setLoading] = useState(false)
  const [showPassword, setShowPassword] = useState(false)
  const [showConfirmPassword, setShowConfirmPassword] = useState(false)
  const [verifyModal, setVerifyModal] = useState(false)
  const [errors, setErrors] = useState<Record<string, string>>({})

  const handleImageSelect = async () => {
    const result = await ImagePicker.launchImageLibraryAsync({
      mediaTypes: ImagePicker.MediaTypeOptions.Images,
      allowsEditing: true,
      aspect: [1, 1],
      quality: 0.8,
    })
    if (!result.canceled) {
      setFormData({ ...formData, photo: result.assets[0].uri })
    }
  }

  const handleFileSelect = async () => {
    const result = await DocumentPicker.getDocumentAsync({
      type: ['application/pdf', 'image/*'],
      copyToCacheDirectory: true,
    })
    if (result.canceled || !result.assets[0]) return
    setFormData({ ...formData, document: result.assets[0] })
  }

  const validateForm = (): boolean => {
    const newErrors: Record<string, string> = {}

    if (!formData.firstname.trim()) newErrors.firstname = 'First name is required'
    if (!formData.lastname.trim()) newErrors.lastname = 'Last name is required'
    if (!formData.contactnumber.trim()) newErrors.contactnumber = 'Contact number is required'
    if (!/^\d+$/.test(formData.contactnumber)) newErrors.contactnumber = 'Contact number must contain only digits'
    if (!formData.address.trim()) newErrors.address = 'Address is required'
    if (!formData.username.trim()) newErrors.username = 'Username is required'
    if (!formData.password.trim()) newErrors.password = 'Password is required'
    if (formData.password !== confirmPassword) newErrors.password = 'Passwords do not match'
    if (!formData.email.trim()) newErrors.email = 'Email is required'
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formData.email)) newErrors.email = 'Enter a valid email address'
    if (!formData.document) newErrors.document = 'Legitimacy document is required'

    setErrors(newErrors)
    return Object.keys(newErrors).length === 0
  }

  const [tempToken, setTempToken] = useState<string | null>(null);
  const handleSubmit = async () => {
    if (!validateForm()) {
      Alert.alert('Validation Error', 'Please fix the errors above.')
      return
    }

    setLoading(true)
    try {
      const apiUrl = process.env.REACT_APP_API_URL || 'http://192.168.1.10:8000/API'

      const formDataToSend = new FormData()
      formDataToSend.append('firstname', formData.firstname)
      formDataToSend.append('lastname', formData.lastname)
      formDataToSend.append('middleinitial', formData.middleinitial)
      formDataToSend.append('contactnumber', formData.contactnumber)
      formDataToSend.append('address', formData.address)
      formDataToSend.append('username', formData.username)
      formDataToSend.append('password', formData.password)
      formDataToSend.append('email', formData.email)

      // Attach profile photo
      if (formData.photo) {
        const photoUri = formData.photo
        const photoName = photoUri.split('/').pop() || 'photo.jpg'
        formDataToSend.append('photo', {
          uri: photoUri,
          name: photoName,
          type: 'image/jpeg',
        } as any)
      }

      // Attach legitimacy document
      if (formData.document) {
        formDataToSend.append('document', {
          uri: formData.document.uri,
          name: formData.document.name,
          type: formData.document.mimeType || 'application/octet-stream',
        } as any)
      }

      // Send to seller_registration2.php (Step 1: validation + temp storage)

      const response = await fetch(`${apiUrl}/API_seller_register_process.php`, {
        method: 'POST',
        body: formDataToSend,
        headers: { Accept: 'application/json' },
      })

      const data = await response.json()

      if (data.success) {
        // Store temp_token for verification
        setTempToken(data.temp_token || null)
        // Show verification modal
        setVerifyModal(true)
      } else {
        Alert.alert('Registration Error', data.message || 'Failed to register.')
      }
    } catch (error) {
      console.error('Registration error:', error)
      Alert.alert('Error', 'Failed to connect to the server.')
    } finally {
      setLoading(false)
    }
  }


  
  const handleVerifyCode = async (code: string) => {
    if (!tempToken) {
      Alert.alert('Error', 'No registration token found. Please register again.')
      return
    }

    try {
      const apiUrl = process.env.REACT_APP_API_URL || 'http://192.168.1.10:8000/API'

      const response = await fetch(`${apiUrl}/API_seller_verification.php`, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({
          code,
          temp_token: tempToken, // <-- must include this!
        }),
      })

      const data = await response.json()

      if (data.success) {
        setVerifyModal(false)
        Alert.alert('Success', 'Account created successfully!', [
          { text: 'Go to Login', onPress: () => navigation.navigate('Login') },
        ])
      } else {
        Alert.alert('Verification Failed', data.message || 'Invalid verification code.')
      }
    } catch (error) {
      console.error('Verification error:', error)
      Alert.alert('Error', 'Failed to verify code. Please try again.')
    }
  }


  return (
    <KeyboardAvoidingView
      behavior={Platform.OS === 'ios' ? 'padding' : 'height'}
      style={styles.container}
    >
      <ScrollView style={styles.scrollView} contentContainerStyle={styles.scrollContent}>
        {/* Back Button */}
        <TouchableOpacity
          style={styles.backButton}
          onPress={() => navigation.goBack()}
        >
          <Ionicons name="arrow-back" size={24} color={COLORS.dark} />
        </TouchableOpacity>

        {/* Form Container */}
        <View style={styles.formContainer}>
          <Text style={styles.formTitle}>Seller Registration</Text>

          {/* Profile Photo Section */}
          <TouchableOpacity style={styles.imagePicker} onPress={handleImageSelect}>
            {formData.photo ? (
              <Image source={{ uri: formData.photo }} style={styles.profileImage} />
            ) : (
              <View style={styles.imagePlaceholder}>
                <Ionicons name="camera" size={40} color={COLORS.dark} />
                <Text style={styles.imageText}>Upload Profile Photo</Text>
                <Text style={styles.imageSubText}>(Optional)</Text>
              </View>
            )}
          </TouchableOpacity>

          {/* Form Fields */}
          <View style={styles.section}>
            <Text style={styles.sectionTitle}>Personal Information</Text>

            {/* First Name */}
            <Text style={styles.label}>First Name *</Text>
            <TextInput
              style={[styles.input, errors.firstname && styles.inputError]}
              placeholder="Enter first name"
              value={formData.firstname}
              onChangeText={(text) => {
                setFormData({ ...formData, firstname: text })
                setErrors({ ...errors, firstname: '' })
              }}
              placeholderTextColor="#999"
            />
            {errors.firstname && <Text style={styles.errorMessage}>{errors.firstname}</Text>}

            {/* Last Name */}
            <Text style={styles.label}>Last Name *</Text>
            <TextInput
              style={[styles.input, errors.lastname && styles.inputError]}
              placeholder="Enter last name"
              value={formData.lastname}
              onChangeText={(text) => {
                setFormData({ ...formData, lastname: text })
                setErrors({ ...errors, lastname: '' })
              }}
              placeholderTextColor="#999"
            />
            {errors.lastname && <Text style={styles.errorMessage}>{errors.lastname}</Text>}

            {/* Middle Initial */}
            <Text style={styles.label}>Middle Initial</Text>
            <TextInput
              style={styles.input}
              placeholder="M.I."
              maxLength={1}
              value={formData.middleinitial}
              onChangeText={(text) => setFormData({ ...formData, middleinitial: text.toUpperCase() })}
              placeholderTextColor="#999"
            />

            {/* Contact Number */}
            <Text style={styles.label}>Contact Number *</Text>
            <TextInput
              style={[styles.input, errors.contactnumber && styles.inputError]}
              placeholder="09XXXXXXXXX"
              keyboardType="phone-pad"
              value={formData.contactnumber}
              onChangeText={(text) => {
                setFormData({ ...formData, contactnumber: text })
                setErrors({ ...errors, contactnumber: '' })
              }}
              placeholderTextColor="#999"
            />
            {errors.contactnumber && <Text style={styles.errorMessage}>{errors.contactnumber}</Text>}

            {/* Address */}
            <Text style={styles.label}>Address *</Text>
            <TextInput
              style={[styles.input, errors.address && styles.inputError]}
              placeholder="Enter your address"
              value={formData.address}
              onChangeText={(text) => {
                setFormData({ ...formData, address: text })
                setErrors({ ...errors, address: '' })
              }}
              placeholderTextColor="#999"
              multiline
            />
            {errors.address && <Text style={styles.errorMessage}>{errors.address}</Text>}
          </View>

          {/* Account Information Section */}
          <View style={styles.section}>
            <Text style={styles.sectionTitle}>Account Information</Text>

            {/* Email */}
            <Text style={styles.label}>Email Address *</Text>
            <TextInput
              style={[styles.input, errors.email && styles.inputError]}
              placeholder="your@email.com"
              keyboardType="email-address"
              autoCapitalize="none"
              value={formData.email}
              onChangeText={(text) => {
                setFormData({ ...formData, email: text })
                setErrors({ ...errors, email: '' })
              }}
              placeholderTextColor="#999"
            />
            {errors.email && <Text style={styles.errorMessage}>{errors.email}</Text>}

            {/* Username */}
            <Text style={styles.label}>Username *</Text>
            <TextInput
              style={[styles.input, errors.username && styles.inputError]}
              placeholder="Choose a username"
              autoCapitalize="none"
              value={formData.username}
              onChangeText={(text) => {
                setFormData({ ...formData, username: text })
                setErrors({ ...errors, username: '' })
              }}
              placeholderTextColor="#999"
            />
            {errors.username && <Text style={styles.errorMessage}>{errors.username}</Text>}

            {/* Password */}
            <Text style={styles.label}>Password *</Text>
            <View style={styles.passwordContainer}>
              <TextInput
                style={[styles.input, styles.passwordInput, errors.password && styles.inputError]}
                placeholder="Enter password"
                secureTextEntry={!showPassword}
                value={formData.password}
                onChangeText={(text) => {
                  setFormData({ ...formData, password: text })
                  setErrors({ ...errors, password: '' })
                }}
                placeholderTextColor="#999"
              />
              <TouchableOpacity
                onPress={() => setShowPassword(!showPassword)}
                style={styles.eyeIcon}
              >
                <Ionicons
                  name={showPassword ? 'eye' : 'eye-off'}
                  size={20}
                  color={COLORS.dark}
                />
              </TouchableOpacity>
            </View>

            {/* Confirm Password */}
            <Text style={styles.label}>Confirm Password *</Text>
            <View style={styles.passwordContainer}>
              <TextInput
                style={[styles.input, styles.passwordInput, errors.password && styles.inputError]}
                placeholder="Confirm password"
                secureTextEntry={!showConfirmPassword}
                value={confirmPassword}
                onChangeText={(text) => {
                  setConfirmPassword(text)
                  setErrors({ ...errors, password: '' })
                }}
                placeholderTextColor="#999"
              />
              <TouchableOpacity
                onPress={() => setShowConfirmPassword(!showConfirmPassword)}
                style={styles.eyeIcon}
              >
                <Ionicons
                  name={showConfirmPassword ? 'eye' : 'eye-off'}
                  size={20}
                  color={COLORS.dark}
                />
              </TouchableOpacity>
            </View>
            {errors.password && <Text style={styles.errorMessage}>{errors.password}</Text>}
          </View>

          {/* Document Upload Section */}
          <View style={styles.section}>
            <Text style={styles.sectionTitle}>Verification</Text>

            {/* Legitimacy Document */}
            <Text style={styles.label}>Legitimacy Document *</Text>
            <TouchableOpacity
              style={[styles.fileButton, errors.document && styles.fileButtonError]}
              onPress={handleFileSelect}
            >
              <Ionicons name="document-attach" size={22} color={COLORS.dark} />
              <Text style={styles.fileButtonText}>
                {formData.document ? formData.document.name : 'Upload legitimacy document'}
              </Text>
            </TouchableOpacity>
            {errors.document && <Text style={styles.errorMessage}>{errors.document}</Text>}
            <Text style={styles.helperText}>Please upload a valid file to verify legitimacy (PDF or image)</Text>
          </View>

          {/* Register Button */}
          <TouchableOpacity
            style={[styles.registerButton, loading && styles.registerButtonDisabled]}
            onPress={handleSubmit}
            disabled={loading}
          >
            {loading ? (
              <ActivityIndicator color={COLORS.white} />
            ) : (
              <Text style={styles.registerButtonText}>Register</Text>
            )}
          </TouchableOpacity>

          {/* Login Link */}
          <TouchableOpacity onPress={() => navigation.navigate('Login')}>
            <Text style={styles.loginLink}>Already have an account? Login</Text>
          </TouchableOpacity>
        </View>

        {/* Verification Modal */}
        <VerificationModal
          visible={verifyModal}
          onVerify={handleVerifyCode}
          loading={loading}
        />
      </ScrollView>
    </KeyboardAvoidingView>
  )
}

// Styles
const styles = StyleSheet.create({
  container: {
    flex: 1,
    backgroundColor: COLORS.primary,
  },
  scrollView: {
    flex: 1,
  },
  scrollContent: {
    padding: 16,
    paddingBottom: 40,
  },
  backButton: {
    marginBottom: 16,
  },
  formContainer: {
    backgroundColor: COLORS.secondary,
    borderRadius: 20,
    padding: 24,
    shadowColor: '#000',
    shadowOffset: { width: 0, height: 4 },
    shadowOpacity: 0.15,
    shadowRadius: 8,
    elevation: 5,
  },
  formTitle: {
    fontSize: 28,
    fontWeight: '700',
    color: COLORS.white,
    textAlign: 'center',
    marginBottom: 24,
  },
  section: {
    marginBottom: 24,
  },
  sectionTitle: {
    fontSize: 16,
    fontWeight: '600',
    color: COLORS.dark,
    marginBottom: 16,
    paddingBottom: 8,
    borderBottomWidth: 1,
    borderBottomColor: `${COLORS.dark}20`,
  },
  label: {
    fontSize: 14,
    fontWeight: '500',
    color: COLORS.dark,
    marginBottom: 8,
  },
  input: {
    backgroundColor: COLORS.white,
    borderRadius: 12,
    padding: 14,
    marginBottom: 16,
    fontSize: 16,
    color: COLORS.dark,
    borderWidth: 1,
    borderColor: 'transparent',
  },
  inputError: {
    borderColor: COLORS.error,
    backgroundColor: `${COLORS.error}08`,
  },
  errorMessage: {
    color: COLORS.error,
    fontSize: 12,
    fontWeight: '500',
    marginTop: -12,
    marginBottom: 12,
  },
  passwordContainer: {
    position: 'relative',
    marginBottom: 16,
  },
  passwordInput: {
    paddingRight: 40,
  },
  eyeIcon: {
    position: 'absolute',
    right: 14,
    top: 14,
  },
  imagePicker: {
    alignItems: 'center',
    marginBottom: 24,
  },
  imagePlaceholder: {
    width: 120,
    height: 120,
    borderRadius: 60,
    borderWidth: 2,
    borderColor: COLORS.dark,
    justifyContent: 'center',
    alignItems: 'center',
    backgroundColor: COLORS.white,
  },
  imageText: {
    fontSize: 12,
    fontWeight: '600',
    color: COLORS.dark,
    marginTop: 8,
    textAlign: 'center',
  },
  imageSubText: {
    fontSize: 10,
    color: `${COLORS.dark}80`,
  },
  profileImage: {
    width: 120,
    height: 120,
    borderRadius: 60,
    borderWidth: 2,
    borderColor: COLORS.dark,
  },
  fileButton: {
    flexDirection: 'row',
    alignItems: 'center',
    justifyContent: 'center',
    backgroundColor: COLORS.white,
    borderRadius: 12,
    padding: 14,
    marginBottom: 8,
    borderWidth: 1,
    borderColor: COLORS.dark,
  },
  fileButtonError: {
    borderColor: COLORS.error,
    backgroundColor: `${COLORS.error}08`,
  },
  fileButtonText: {
    color: COLORS.dark,
    fontWeight: '600',
    marginLeft: 8,
    flex: 1,
  },
  helperText: {
    fontSize: 12,
    color: `${COLORS.dark}70`,
    marginBottom: 16,
  },
  registerButton: {
    backgroundColor: COLORS.accent,
    borderRadius: 12,
    padding: 16,
    alignItems: 'center',
    marginBottom: 12,
  },
  registerButtonDisabled: {
    opacity: 0.6,
  },
  registerButtonText: {
    color: COLORS.white,
    fontSize: 16,
    fontWeight: '700',
  },
  loginLink: {
    color: COLORS.dark,
    fontSize: 14,
    fontWeight: '700',
    textDecorationLine: 'underline',
    textAlign: 'center',
  },
  // Modal styles
  modalOverlay: {
    flex: 1,
    backgroundColor: 'rgba(0, 0, 0, 0.6)',
    justifyContent: 'center',
    alignItems: 'center',
    padding: 16,
  },
  modalContent: {
    backgroundColor: COLORS.white,
    borderRadius: 16,
    padding: 24,
    width: '100%',
    maxWidth: 350,
  },
  modalTitle: {
    fontSize: 20,
    fontWeight: '700',
    color: COLORS.dark,
    marginBottom: 8,
    textAlign: 'center',
  },
  modalSubtitle: {
    fontSize: 14,
    color: `${COLORS.dark}80`,
    marginBottom: 20,
    textAlign: 'center',
    lineHeight: 20,
  },
  codeInput: {
    backgroundColor: COLORS.light,
    borderRadius: 12,
    padding: 14,
    marginBottom: 8,
    fontSize: 18,
    color: COLORS.dark,
    textAlign: 'center',
    letterSpacing: 2,
    fontWeight: '600',
    borderWidth: 1,
    borderColor: COLORS.primary,
  },
  errorText: {
    color: COLORS.error,
    fontSize: 12,
    fontWeight: '500',
    marginBottom: 12,
    textAlign: 'center',
  },
  verifyButton: {
    backgroundColor: COLORS.accent,
    borderRadius: 12,
    padding: 14,
    alignItems: 'center',
    marginTop: 12,
  },
  disabledButton: {
    opacity: 0.6,
  },
  verifyButtonText: {
    color: COLORS.white,
    fontSize: 15,
    fontWeight: '700',
  },
})

export default SellerRegistrationScreen
